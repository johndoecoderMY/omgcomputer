<?php

namespace App\Http\Controllers;

use App\Mail\RepairBillingVerificationMail;
use App\Models\Attachment;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\RepairTicket;
use App\Models\RepairTicketUpdate;
use App\Models\User;
use App\Rules\AssignableUser;
use App\Services\WorkspaceNotifier;
use App\Support\AssignmentAccess;
use App\Support\DataTableQueryBuilder;
use App\Support\RepairTicketIssueSanitizer;
use App\Support\StatusBadge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\QueryBuilder\AllowedFilter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class RepairTicketController extends Controller
{
    public function trackingForm(Request $request): View
    {
        $data = $request->validate([
            'ticket_number' => ['nullable', 'string', 'max:64'],
        ]);

        return view('repairs.track', [
            'ticketNumber' => $data['ticket_number'] ?? '',
        ]);
    }

    public function track(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'ticket_number' => ['required', 'string', 'max:64'],
        ]);

        return $this->showTrackingTicket($data['ticket_number'], $request);
    }

    public function trackByNumber(Request $request, string $ticketNumber): View|RedirectResponse
    {
        return $this->showTrackingTicket($ticketNumber, $request);
    }

    public function sendBillingVerificationCode(Request $request, string $ticketNumber): RedirectResponse
    {
        $requestKey = 'repair-billing-code-send:'.hash('sha256', strtolower(trim($ticketNumber)));
        if (RateLimiter::tooManyAttempts($requestKey, 3)) {
            return back()->withErrors([
                'billing_verification' => 'Too many verification code requests. Please try again later.',
            ]);
        }
        RateLimiter::hit($requestKey, 3600);

        $ticket = RepairTicket::query()
            ->with('customer')
            ->whereRaw('LOWER(ticket_number) = ?', [strtolower(trim($ticketNumber))])
            ->first();
        $email = trim((string) $ticket?->customer?->email);

        if ($ticket && $ticket->billingDocuments()->exists() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $code = (string) random_int(100000, 999999);
            Cache::put(
                $this->billingVerificationCodeKey($ticket->id),
                Hash::make($code),
                now()->addMinutes(10),
            );
            RateLimiter::clear($this->billingVerificationAttemptKey($ticket->id));
            Mail::to($email)->send(new RepairBillingVerificationMail($ticket, $code));
        }

        return back()->with('billing_code_sent', true);
    }

    public function verifyBillingCode(Request $request, string $ticketNumber): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $ticket = RepairTicket::query()
            ->whereRaw('LOWER(ticket_number) = ?', [strtolower(trim($ticketNumber))])
            ->first();

        if (! $ticket || ! $ticket->billingDocuments()->exists()) {
            return back()->withErrors([
                'billing_verification' => 'The verification code is invalid or expired.',
            ]);
        }

        $attemptKey = $this->billingVerificationAttemptKey($ticket->id);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return back()->withErrors([
                'billing_verification' => 'Too many verification attempts. Request a new code.',
            ]);
        }
        RateLimiter::hit($attemptKey, 600);

        $codeHash = Cache::get($this->billingVerificationCodeKey($ticket->id));
        if (! is_string($codeHash) || ! Hash::check($data['code'], $codeHash)) {
            return back()->withErrors([
                'billing_verification' => 'The verification code is invalid or expired.',
            ]);
        }

        Cache::forget($this->billingVerificationCodeKey($ticket->id));
        RateLimiter::clear($attemptKey);
        $request->session()->put(
            $this->billingVerificationSessionKey($ticket->id),
            now()->addMinutes(15)->timestamp,
        );

        return redirect()->route('repairs.track.show', $ticket->ticket_number)
            ->with('billing_verified', true);
    }

    private function showTrackingTicket(string $ticketNumber, Request $request): View|RedirectResponse
    {
        $ticket = RepairTicket::query()
            ->whereRaw('LOWER(ticket_number) = ?', [strtolower(trim($ticketNumber))])
            ->with(['updates' => fn ($updates) => $updates
                ->select(['id', 'repair_ticket_id', 'title', 'customer_details', 'status', 'created_at'])
                ->with('attachments')
                ->oldest()])
            ->first();

        if (! $ticket) {
            return redirect()->route('repairs.track.form')
                ->withErrors(['ticket_number' => 'We could not find a repair with that service number.'])
                ->withInput(['ticket_number' => $ticketNumber]);
        }

        $verificationKey = $this->billingVerificationSessionKey($ticket->id);
        $verifiedUntil = $request->session()->get($verificationKey);
        $billingVerified = is_numeric($verifiedUntil) && (int) $verifiedUntil > now()->timestamp;
        if ($request->session()->has($verificationKey) && ! $billingVerified) {
            $request->session()->forget($verificationKey);
        }
        $billingDocuments = $billingVerified
            ? $ticket->billingDocuments()->latest('issue_date')->latest('id')->get()
            : collect();
        $billingCodeAvailable = Cache::has($this->billingVerificationCodeKey($ticket->id));

        return view('repairs.track', [
            'trackingTicket' => $ticket,
            'ticketNumber' => $ticket->ticket_number,
            'billingVerified' => $billingVerified,
            'billingDocuments' => $billingDocuments,
            'billingCodeAvailable' => $billingCodeAvailable,
        ]);
    }

    private function billingVerificationCodeKey(int $ticketId): string
    {
        return 'repair-billing-code:'.$ticketId;
    }

    private function billingVerificationAttemptKey(int $ticketId): string
    {
        return 'repair-billing-code-attempt:'.$ticketId;
    }

    private function billingVerificationSessionKey(int $ticketId): string
    {
        return 'repair_billing_verified_'.$ticketId;
    }

    public function trackingPhoto(Attachment $attachment): BinaryFileResponse
    {
        abort_unless(
            $attachment->attachable_type === RepairTicketUpdate::class
                && in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
                && Storage::disk('local')->exists($attachment->path),
            404,
        );

        return response()->file(Storage::disk('local')->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function index(Request $request): View
    {
        return view('tickets.index', [
            'statuses' => RepairTicket::STATUSES,
        ]);
    }

    public function datatable(Request $request)
    {
        $query = RepairTicket::query()->with(['customer', 'project', 'assignees']);
        if ($request->user()->hasRole('customer')) {
            $email = strtolower(trim($request->user()->email));
            $query->whereHas('customer', fn (Builder $customers) => $customers
                ->whereRaw('LOWER(email) = ?', [$email]));
        }

        if ($request->filled('status') && isset(RepairTicket::STATUSES[$request->input('status')])) {
            $query->where('status', $request->input('status'));
        }
        if ($request->input('assigned') === 'unassigned') {
            $query->whereDoesntHave('assignees');
        } elseif ($request->input('assigned') === 'mine') {
            $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($request->user()->id));
        }

        return DataTables::eloquent(DataTableQueryBuilder::for($query, $request, [
            'status' => AllowedFilter::exact('status'),
            'priority' => AllowedFilter::exact('priority'),
            'ticket_number' => AllowedFilter::partial('ticket_number'),
            'device_model' => AllowedFilter::partial('device_model'),
        ]))
            ->filter(function (Builder $tickets) use ($request): void {
                $search = trim((string) $request->input('search.value', ''));
                if ($search === '') {
                    return;
                }

                $tickets->where(function (Builder $matches) use ($search): void {
                    $matches->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('device_type', 'like', "%{$search}%")
                        ->orWhere('device_model', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('issue_description', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn (Builder $project) => $project->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('assignees', fn (Builder $assignees) => $assignees->where('name', 'like', "%{$search}%"));
                });
            }, true)
            ->addColumn('ticket', fn (RepairTicket $ticket): string => sprintf(
                '<a class="fw-semibold" href="%s">%s</a><div class="small text-body-secondary">%s</div>',
                e(route('tickets.show', $ticket)),
                e($ticket->ticket_number),
                e($ticket->received_at->format('M j, Y')),
            ))
            ->addColumn('customer_name', fn (RepairTicket $ticket): string =>
                ($ticket->customer
                    ? $ticket->customer->name.($ticket->customer->nickname ? ' ('.$ticket->customer->nickname.')' : '')
                    : ($ticket->face_to_face_name
                        ? $ticket->face_to_face_name.($ticket->face_to_face_nickname ? ' ('.$ticket->face_to_face_nickname.')' : '')
                        : 'Face-to-face customer')))
            ->addColumn('device', fn (RepairTicket $ticket): string => $ticket->device_model ?: $ticket->device_type ?: '—')
            ->addColumn('project_name', fn (RepairTicket $ticket): string => $ticket->project?->name ?: '—')
            ->addColumn('status_label', fn (RepairTicket $ticket): string => (string) StatusBadge::make(
                $ticket->status,
                RepairTicket::STATUSES[$ticket->status] ?? $ticket->status,
            ))
            ->addColumn('priority_label', fn (RepairTicket $ticket): string => RepairTicket::PRIORITIES[$ticket->priority] ?? $ticket->priority)
            ->addColumn('assignee_name', fn (RepairTicket $ticket): string => e($ticket->assignees->pluck('name')->join(', ') ?: 'Unassigned'))
            ->addColumn('due_date', fn (RepairTicket $ticket): string => $ticket->due_at?->format('M j, Y') ?? '—')
            ->addColumn('mobile_details', fn (RepairTicket $ticket): string => sprintf(
                '<details class="ticket-mobile-details"><summary>More details</summary><dl class="row g-2 mb-0 mt-2">'
                    .'<dt class="col-5">Customer</dt><dd class="col-7">%s</dd>'
                    .'<dt class="col-5">Device</dt><dd class="col-7">%s</dd>'
                    .'<dt class="col-5">Project</dt><dd class="col-7">%s</dd>'
                    .'<dt class="col-5">Priority</dt><dd class="col-7">%s</dd>'
                    .'<dt class="col-5">Assigned to</dt><dd class="col-7">%s</dd>'
                    .'<dt class="col-5">Due</dt><dd class="col-7">%s</dd>'
                    .'</dl></details>',
                e($ticket->customer
                    ? $ticket->customer->name.($ticket->customer->nickname ? ' ('.$ticket->customer->nickname.')' : '')
                    : ($ticket->face_to_face_name
                        ? $ticket->face_to_face_name.($ticket->face_to_face_nickname ? ' ('.$ticket->face_to_face_nickname.')' : '')
                        : 'Face-to-face customer')),
                e($ticket->device_model ?: $ticket->device_type ?: '—'),
                e($ticket->project?->name ?: '—'),
                e(RepairTicket::PRIORITIES[$ticket->priority] ?? $ticket->priority),
                e($ticket->assignees->pluck('name')->join(', ') ?: 'Unassigned'),
                e($ticket->due_at?->format('M j, Y') ?? '—'),
            ))
            ->addColumn('actions', fn (RepairTicket $ticket): string => sprintf(
                '<a class="btn btn-sm btn-outline-primary" href="%s">Open</a>',
                e(route('tickets.show', $ticket)),
            ))
            ->rawColumns(['ticket', 'status_label', 'mobile_details', 'actions'])
            ->toJson();
    }

    public function create(Request $request): View|RedirectResponse
    {
        abort_if($request->user()->hasRole('customer'), 403);

        $booking = $request->filled('booking_id')
            ? Booking::query()->with('customer')->findOrFail($request->integer('booking_id'))
            : null;
        if ($booking?->repair_ticket_id) {
            return redirect()->route('tickets.show', $booking->repair_ticket_id);
        }
        $customer = $booking?->customer;

        return view('tickets.create', [
            'ticket' => new RepairTicket([
                'customer_id' => $customer?->id ?? ($request->integer('customer_id') ?: null),
                'device_type' => $booking ? 'Computer' : null,
                'device_model' => $booking?->device_model,
                'pickup_address' => $booking?->pickup_address,
                'dropoff_address' => $booking?->dropoff_address,
                'pickup_latitude' => $booking?->pickup_latitude,
                'pickup_longitude' => $booking?->pickup_longitude,
                'dropoff_latitude' => $booking?->dropoff_latitude,
                'dropoff_longitude' => $booking?->dropoff_longitude,
                'issue_description' => $booking
                    ? trim($booking->service_name."\n\n".($booking->request_notes ?? ''))
                    : null,
                'priority' => 'normal',
            ]),
            'booking' => $booking,
            'customers' => Customer::query()->orderBy('name')->get(),
            'users' => AssignmentAccess::users()->get(['id', 'name']),
            'statuses' => RepairTicket::STATUSES,
            'priorities' => RepairTicket::PRIORITIES,
        ]);
    }

    public function store(Request $request, WorkspaceNotifier $notifier): RedirectResponse|JsonResponse
    {
        AssignmentAccess::preventNonAdminAssignment($request, ['assigned_to', 'assignees', 'assignees_present']);
        $issueDescription = $request->input('issue_description');
        if (! is_string($issueDescription) || mb_strlen($issueDescription) > 20000) {
            throw ValidationException::withMessages([
                'issue_description' => 'The reported issue may not be greater than 20000 characters.',
            ]);
        }
        $request->merge([
            'issue_description' => app(RepairTicketIssueSanitizer::class)->sanitize($issueDescription),
        ]);

        $data = $request->validate([
            'customer_id' => [
                Rule::requiredIf(fn (): bool => ! $request->boolean('face_to_face') && ! $request->filled('booking_id')),
                'nullable',
                'integer',
                'exists:customers,id',
            ],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'face_to_face' => ['nullable', 'boolean'],
            'face_to_face_name' => ['nullable', 'string', 'max:255'],
            'face_to_face_nickname' => ['nullable', 'string', 'max:255'],
            'face_to_face_email' => ['nullable', 'email', 'max:255'],
            'face_to_face_phone' => ['nullable', 'string', 'max:64'],
            'assigned_to' => ['nullable', 'integer', new AssignableUser],
            'assignees' => ['sometimes', 'array'],
            'assignees.*' => ['integer', 'distinct', new AssignableUser],
            'assignees_present' => ['sometimes', 'boolean'],
            'device_type' => ['nullable', 'string', 'max:80'],
            'device_model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'pickup_address' => ['nullable', 'string', 'max:1000'],
            'dropoff_address' => ['nullable', 'string', 'max:1000'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:pickup_longitude'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:pickup_latitude'],
            'dropoff_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:dropoff_longitude'],
            'dropoff_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:dropoff_latitude'],
            'issue_description' => ['required', 'string', 'max:20000'],
            'priority' => ['required', Rule::in(array_keys(RepairTicket::PRIORITIES))],
            'due_at' => ['nullable', 'date'],
        ]);
        foreach (['pickup_address', 'dropoff_address'] as $addressField) {
            if ($request->exists($addressField) && $data[$addressField] === null) {
                $data[$addressField] = '';
            }
        }
        $faceToFace = (bool) ($data['face_to_face'] ?? false);
        unset($data['face_to_face']);
        if ($faceToFace) {
            if (! trim((string) ($data['face_to_face_email'] ?? '')) && ! trim((string) ($data['face_to_face_phone'] ?? ''))) {
                throw ValidationException::withMessages([
                    'face_to_face_contact' => 'Enter a contact number or email for the face-to-face customer.',
                ]);
            }
            $data['pickup_address'] = null;
            $data['dropoff_address'] = null;
            $data['pickup_latitude'] = null;
            $data['pickup_longitude'] = null;
            $data['dropoff_latitude'] = null;
            $data['dropoff_longitude'] = null;
        } else {
            $data['face_to_face_name'] = null;
            $data['face_to_face_nickname'] = null;
            $data['face_to_face_email'] = null;
            $data['face_to_face_phone'] = null;
        }
        if (! $faceToFace && ! ($data['booking_id'] ?? null) && ! ($data['customer_id'] ?? null)) {
            throw ValidationException::withMessages([
                'customer_id' => 'Select a customer or choose face-to-face.',
            ]);
        }
        if (mb_strlen(html_entity_decode(strip_tags($data['issue_description']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) > 5000) {
            throw ValidationException::withMessages([
                'issue_description' => 'The reported issue may not be greater than 5000 characters.',
            ]);
        }
        $bookingId = $data['booking_id'] ?? null;
        unset($data['booking_id']);
        $assignees = $this->assigneeIds($request, $data);
        unset($data['assignees'], $data['assignees_present'], $data['assigned_to']);

        $ticket = DB::transaction(function () use ($data, $request, $assignees, $bookingId, $faceToFace): RepairTicket {
            $booking = $bookingId
                ? Booking::query()->with('customer')->lockForUpdate()->findOrFail($bookingId)
                : null;
            if ($booking?->repair_ticket_id) {
                throw ValidationException::withMessages([
                    'booking_id' => 'This booking already has a repair ticket.',
                ]);
            }
            $customer = $booking?->customer;
            if ($booking && ! $customer) {
                $customer = Customer::query()->firstOrCreate(
                    ['email' => $booking->customer_email],
                    [
                        'name' => $booking->customer_name,
                        'phone' => $booking->customer_phone,
                    ],
                );
                $booking->update(['customer_id' => $customer->id]);
            }
            if (! $customer && ! $faceToFace) {
                $customer = Customer::query()->findOrFail($data['customer_id']);
            }
            $data['pickup_address'] ??= $booking?->pickup_address;
            $data['dropoff_address'] ??= $booking?->dropoff_address;
            foreach (['pickup_latitude', 'pickup_longitude', 'dropoff_latitude', 'dropoff_longitude'] as $coordinateField) {
                if ($booking && ! $request->exists($coordinateField)) {
                    $data[$coordinateField] = $booking->{$coordinateField};
                }
            }
            $ticket = RepairTicket::create([
                ...$data,
                'customer_id' => $customer?->id,
                'assigned_to' => $assignees[0] ?? null,
                'created_by_user_id' => $request->user()->id,
                'ticket_number' => 'TEMP-'.Str::upper(Str::random(12)),
                'project_id' => null,
                'status' => 'new',
                'received_at' => now(),
            ]);
            $ticket->update([
                'ticket_number' => 'RT-'.now()->format('Y').'-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT),
            ]);
            $ticket->updates()->create([
                'user_id' => $request->user()->id,
                'title' => 'Device received',
                'status' => 'new',
            ]);

            $ticket->assignees()->sync($assignees);
            $booking?->update(['repair_ticket_id' => $ticket->id]);

            return $ticket;
        });
        $ticket->load(['creator', 'assignees']);
        $notifier->notifyUsers(
            $ticket->assignees,
            $request->user(),
            'Repair ticket assigned',
            sprintf('You have been assigned repair ticket %s.', $ticket->ticket_number),
            route('tickets.show', $ticket),
        );
        $notifier->notifyUsers(
            collect([$ticket->creator]),
            $request->user(),
            'Repair ticket created',
            sprintf('Repair ticket %s was created.', $ticket->ticket_number),
            route('tickets.show', $ticket),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Repair ticket created.',
                'redirect_url' => route('tickets.show', $ticket),
            ], 201);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', 'Repair ticket created.');
    }

    public function createCustomerFromTicket(Request $request, RepairTicket $ticket): RedirectResponse
    {
        abort_if(auth()->user()->hasRole('customer'), 403);
        abort_if($ticket->customer_id !== null, 409, 'This ticket is already linked to a customer record.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nickname' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:64'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        $customer = null;
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($email !== '') {
            $customer = Customer::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower($email)])
                ->first();
        }
        if (! $customer && $phone !== '') {
            $customer = Customer::query()
                ->whereRaw('LOWER(TRIM(phone)) = ?', [strtolower($phone)])
                ->first();
        }

        $customer ??= Customer::query()->create([
            'name' => $data['name'],
            'nickname' => trim((string) ($data['nickname'] ?? '')) ?: null,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'company' => trim((string) ($data['company'] ?? '')) ?: null,
        ]);
        $nickname = trim((string) ($data['nickname'] ?? ''));
        if ($customer->nickname === null && $nickname !== '') {
            $customer->update(['nickname' => $nickname]);
        }

        $ticket->update([
            'customer_id' => $customer->id,
            'face_to_face_name' => null,
            'face_to_face_nickname' => null,
            'face_to_face_email' => null,
            'face_to_face_phone' => null,
        ]);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Customer record created and linked to this repair ticket.');
    }

    public function show(Request $request, RepairTicket $ticket): View
    {
        if ($request->user()->hasRole('customer')) {
            abort_if(! $ticket->customer_id, 404);
            abort_unless(
                strtolower(trim((string) $ticket->customer()->value('email'))) === strtolower(trim($request->user()->email)),
                404,
            );
        }

        $ticket->load([
            'customer.project',
            'booking',
            'project',
            'assignees',
            'billingDocuments' => fn ($documents) => $documents->latest('id'),
            'attachments.uploader',
            'updates.user',
            'updates.attachments.uploader',
            'attachments.uploader',
            'updates.user',
            'updates.attachments.uploader',
        ]);
        if ($request->user()->hasRole('customer')) {
            $customerEmail = strtolower(trim($request->user()->email));
            $ticket->load(['billingDocuments' => fn ($documents) => $documents
                ->whereIn('type', ['invoice', 'quotation'])
                ->where('status', '!=', 'draft')
                ->whereRaw('LOWER(TRIM(customer_email)) = ?', [$customerEmail])
                ->latest('id')]);
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'users' => AssignmentAccess::users()->get(['id', 'name']),
            'statuses' => RepairTicket::STATUSES,
            'priorities' => RepairTicket::PRIORITIES,
        ]);
    }

    public function update(Request $request, RepairTicket $ticket, WorkspaceNotifier $notifier): RedirectResponse|JsonResponse
    {
        if ($ticket->status === 'closed') {
            return $this->updateClosedTicketStatus($request, $ticket, $notifier);
        }

        $ticket->loadMissing(['creator', 'assignees']);
        $existingAssigneeIds = $ticket->assignees->modelKeys();
        AssignmentAccess::preventNonAdminAssignment($request, ['assigned_to', 'assignees', 'assignees_present']);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RepairTicket::STATUSES))],
            'priority' => ['required', Rule::in(array_keys(RepairTicket::PRIORITIES))],
            'assigned_to' => ['nullable', 'integer', new AssignableUser],
            'assignees' => ['sometimes', 'array'],
            'assignees.*' => ['integer', 'distinct', new AssignableUser],
            'assignees_present' => ['sometimes', 'boolean'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
            'device_model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'pickup_address' => ['nullable', 'string', 'max:1000'],
            'dropoff_address' => ['nullable', 'string', 'max:1000'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:pickup_longitude'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:pickup_latitude'],
            'dropoff_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:dropoff_longitude'],
            'dropoff_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:dropoff_latitude'],
        ]);
        foreach (['pickup_address', 'dropoff_address'] as $addressField) {
            if ($request->exists($addressField) && $data[$addressField] === null) {
                $data[$addressField] = '';
            }
        }
        $assignees = $request->user()->hasRole('admin')
            ? $this->assigneeIds($request, $data)
            : $existingAssigneeIds;
        unset($data['assignees'], $data['assignees_present'], $data['assigned_to']);
        $statusChanged = $ticket->status !== $data['status'];
        DB::transaction(function () use ($ticket, $data, $request, $assignees, $statusChanged): void {
            $ticket->update($data);
            $ticket->assignees()->sync($assignees);
            $ticket->update(['assigned_to' => $assignees[0] ?? null]);
            if ($statusChanged) {
                $ticket->updates()->create([
                    'user_id' => $request->user()->id,
                    'title' => 'Status changed to '.RepairTicket::STATUSES[$data['status']],
                    'status' => $data['status'],
                    'notes' => $data['diagnosis'] ?? null,
                ]);
            }
        });
        $ticket->load(['creator', 'assignees']);
        $newAssigneeIds = array_diff($assignees, $existingAssigneeIds);
        $notifier->notifyUsers(
            $newAssigneeIds === [] ? [] : User::query()->whereKey($newAssigneeIds)->get(),
            $request->user(),
            'Repair ticket assigned',
            sprintf('You have been assigned repair ticket %s.', $ticket->ticket_number),
            route('tickets.show', $ticket),
        );
        $existingRecipients = collect([$ticket->creator])
            ->merge($existingAssigneeIds === [] ? collect() : User::query()->whereKey($existingAssigneeIds)->get());
        $notifier->notifyUsers(
            $existingRecipients,
            $request->user(),
            $statusChanged ? 'Repair ticket updated' : 'Repair ticket details updated',
            sprintf('Repair ticket %s was updated%s.', $ticket->ticket_number, $statusChanged ? ' to '.RepairTicket::STATUSES[$ticket->status] : ''),
            route('tickets.show', $ticket),
        );

        if ($request->expectsJson()) {
            $ticket->load(['assignees', 'updates.user', 'updates.attachments.uploader']);

            return response()->json([
                'message' => 'Repair ticket updated.',
                'status' => $ticket->status,
                'status_html' => view('tickets.partials.status-badge', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
                'updates_html' => view('tickets.partials.update-list', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
                'diagnosis' => $ticket->diagnosis,
                'priority' => $ticket->priority,
                'priority_label' => RepairTicket::PRIORITIES[$ticket->priority] ?? $ticket->priority,
                'assignees' => $ticket->assignees->pluck('name')->all(),
                'assignee_ids' => $ticket->assignees->modelKeys(),
                'due_at' => $ticket->due_at?->format('M j, Y') ?? 'Not set',
                'due_at_value' => $ticket->due_at?->format('Y-m-d') ?? '',
                'device_model' => $ticket->device_model,
                'serial_number' => $ticket->serial_number,
                'pickup_address' => $ticket->pickup_address ?? $ticket->booking?->pickup_address,
                'dropoff_address' => $ticket->dropoff_address ?? $ticket->booking?->dropoff_address,
                'pickup_latitude' => $ticket->pickup_latitude ?? $ticket->booking?->pickup_latitude,
                'pickup_longitude' => $ticket->pickup_longitude ?? $ticket->booking?->pickup_longitude,
                'dropoff_latitude' => $ticket->dropoff_latitude ?? $ticket->booking?->dropoff_latitude,
                'dropoff_longitude' => $ticket->dropoff_longitude ?? $ticket->booking?->dropoff_longitude,
                'has_location_pin' => $ticket->booking?->pickup_latitude !== null
                    || $ticket->booking?->dropoff_latitude !== null
                    || $ticket->pickup_latitude !== null
                    || $ticket->dropoff_latitude !== null,
            ]);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', 'Repair ticket updated.');
    }

    private function updateClosedTicketStatus(Request $request, RepairTicket $ticket, WorkspaceNotifier $notifier): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['closed', 'in_repair'])],
        ]);
        $statusChanged = $ticket->status !== $data['status'];

        if ($statusChanged) {
            DB::transaction(function () use ($ticket, $data, $request): void {
                $ticket->update(['status' => $data['status']]);
                $ticket->updates()->create([
                    'user_id' => $request->user()->id,
                    'title' => 'Warranty follow-up: status changed to '.RepairTicket::STATUSES[$data['status']],
                    'status' => $data['status'],
                ]);
            });

            $ticket->load(['creator', 'assignees']);
            $notifier->notifyUsers(
                collect([$ticket->creator])->merge($ticket->assignees),
                $request->user(),
                'Warranty repair status updated',
                sprintf('Repair ticket %s was reopened for warranty follow-up.', $ticket->ticket_number),
                route('tickets.show', $ticket),
            );
        }

        if ($request->expectsJson()) {
            $ticket->load(['assignees', 'updates.user', 'updates.attachments.uploader']);

            return response()->json([
                'message' => $statusChanged ? 'Ticket reopened for warranty follow-up.' : 'Ticket remains closed.',
                'reload' => $statusChanged,
                'status' => $ticket->status,
                'status_html' => view('tickets.partials.status-badge', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
                'updates_html' => view('tickets.partials.update-list', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
            ]);
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', $statusChanged ? 'Ticket reopened for warranty follow-up.' : 'Ticket remains closed.');
    }

    private function assigneeIds(Request $request, array $data): array
    {
        $ids = $request->exists('assignees_present')
            ? ($data['assignees'] ?? [])
            : (array_key_exists('assignees', $data)
                ? $data['assignees']
                : (isset($data['assigned_to']) ? [(int) $data['assigned_to']] : []));

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public function storeUpdate(Request $request, RepairTicket $ticket, WorkspaceNotifier $notifier): RedirectResponse|JsonResponse
    {
        abort_if($ticket->status === 'closed', 409, 'Closed repair tickets can only have their status changed.');

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'status' => ['required', Rule::in(array_keys(RepairTicket::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
            'customer_details' => ['nullable', 'string', 'max:5000'],
            'photos' => ['prohibited'],
            'captions' => ['prohibited'],
        ]);

        $update = DB::transaction(function () use ($ticket, $data, $request): RepairTicketUpdate {
            $ticket->update(['status' => $data['status']]);

            return $ticket->updates()->create([
                ...$data,
                'user_id' => $request->user()->id,
            ]);
        });

        $ticket->load(['creator', 'assignees']);
        $notifier->notifyUsers(
            collect([$ticket->creator])->merge($ticket->assignees),
            $request->user(),
            'Repair ticket update',
            $update->title
                ? sprintf('Repair ticket %s: %s.', $ticket->ticket_number, $update->title)
                : sprintf('Repair ticket %s: work step updated.', $ticket->ticket_number),
            route('tickets.show', $ticket),
        );

        if ($request->expectsJson()) {
            $ticket->load(['assignees', 'updates.user', 'updates.attachments.uploader']);

            return response()->json([
                'message' => 'Ticket work step added.',
                'status' => $ticket->status,
                'status_html' => view('tickets.partials.status-badge', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
                'updates_html' => view('tickets.partials.update-list', [
                    'ticket' => $ticket,
                    'statuses' => RepairTicket::STATUSES,
                ])->render(),
            ]);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket work step added.');
    }
}
