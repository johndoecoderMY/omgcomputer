<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingDocument extends Model
{
    protected $fillable = [
        'number', 'type', 'status', 'user_id', 'customer_name', 'customer_email',
        'repair_ticket_id', 'project_id', 'customer_phone', 'customer_address', 'issue_date', 'due_date', 'subtotal', 'discount_amount',
        'tax_rate', 'tax_amount', 'total', 'paid_amount', 'notes', 'project_scope',
        'included_revision_rounds', 'project_due_date', 'payment_terms',
        'project_proposal', 'project_payment_methods', 'project_maintenance_terms',
        'guest_payment_token_hash', 'guest_payment_link_expires_at',
        'requires_client_signoff', 'client_signoff_name', 'client_signoff_user_id', 'client_signoff_at',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('customer-recipient', function (Builder $query): void {
            $user = auth()->user();
            if (! $user || ! $user->hasRole('customer')) {
                return;
            }

            $email = strtolower(trim($user->email));
            if ($email === '') {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn('type', ['invoice', 'quotation'])
                ->whereRaw('LOWER(TRIM(customer_email)) = ?', [$email]);
        });
    }

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'project_due_date' => 'date',
            'guest_payment_token_encrypted' => 'encrypted',
            'guest_payment_link_expires_at' => 'datetime',
            'requires_client_signoff' => 'boolean',
            'client_signoff_at' => 'datetime',
            'included_revision_rounds' => 'integer',
            'project_payment_methods' => 'array',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function scopeVisibleToCustomer(Builder $query, User $user): Builder
    {
        $email = strtolower(trim($user->email));
        if ($email === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereIn('type', ['invoice', 'quotation'])
            ->where('status', '!=', 'draft')
            ->whereRaw('LOWER(TRIM(customer_email)) = ?', [$email])
            ->where(function (Builder $documents) use ($user, $email): void {
                $documents->whereHas('project', fn (Builder $projects) => $projects->visibleToCustomer($user))
                    ->orWhereHas('repairTicket.project', fn (Builder $projects) => $projects->visibleToCustomer($user))
                    ->orWhereHas('repairTicket.customer', fn (Builder $customers) => $customers
                        ->whereRaw('LOWER(TRIM(email)) = ?', [$email]))
                    ->orWhere(function (Builder $directDocument): void {
                        $directDocument->whereNull('project_id')->whereNull('repair_ticket_id');
                    });
            });
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillingDocumentItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function repairTicket(): BelongsTo
    {
        return $this->belongsTo(RepairTicket::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function clientSignoffUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_signoff_user_id');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function getDocumentNumberAttribute(): string
    {
        return $this->number;
    }

    public function getBalanceDueAttribute(): float
    {
        return $this->balance;
    }
}
