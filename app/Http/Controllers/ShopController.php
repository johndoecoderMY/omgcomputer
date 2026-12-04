<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomPcBuildDraft;
use App\Models\CustomPcComponent;
use App\Models\CustomPcMarketplaceLink;
use App\Models\InventoryMovement;
use App\Models\InventoryPart;
use App\Models\ShopOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ChipCollect;
use App\Services\InventoryStock;
use App\Services\WorkspaceNotifier;
use App\Support\DataTableQueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Spatie\QueryBuilder\AllowedFilter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class ShopController extends Controller
{
    private const CART_KEY = 'shop_cart';

    private const PRODUCT_UPGRADE_TYPES = ['cpu', 'gpu', 'ram', 'storage'];

    public function products(Request $request): View
    {
        $view = $request->query('view') === 'grid' ? 'grid' : 'list';
        $filters = $this->productListingFilters($request);
        $products = $view === 'grid'
            ? $this->productListingQuery($request, false)->paginate(12)->withQueryString()
            : null;

        return view('shop.products.index', [
            'view' => $view,
            'products' => $products,
            'productCount' => $products?->total() ?? InventoryPart::query()->count(),
            'types' => InventoryPart::TYPES,
            'filters' => $filters,
        ]);
    }

    public function productsGrid(Request $request): RedirectResponse
    {
        return redirect()->route('shop.products.index', [...$request->query(), 'view' => 'grid']);
    }

    public function publicProductsGrid(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->hasRole('customer') && ! $request->routeIs('shop.panel')) {
            return redirect()->route('shop.panel', $request->query());
        }

        $products = $this->productListingQuery($request, true)->paginate(12)->withQueryString();

        return view('shop.public.products.grid', [
            'products' => $products,
            'productCount' => $products->total(),
            'types' => InventoryPart::TYPES,
            'filters' => $this->productListingFilters($request),
            'cartPreviewItems' => $request->user()?->hasRole('customer')
                ? $this->cartPreviewItems($request->session()->get(self::CART_KEY, []))
                : [],
        ]);
    }

    public function publicProductDetails(InventoryPart $product, Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->hasRole('customer') && ! $request->routeIs('shop.panel.products.show')) {
            return redirect()->route('shop.panel.products.show', $product);
        }

        abort_unless($product->is_for_sale && $product->stock_quantity > 0, 404);

        return view('shop.public.products.show', [
            'product' => $product,
            'types' => InventoryPart::TYPES,
            'cartPreviewItems' => $request->user()?->hasRole('customer')
                ? $this->cartPreviewItems($request->session()->get(self::CART_KEY, []))
                : [],
            'upgradeOptions' => $product->type === 'ready_built_pc'
                ? $product->upgradeOptions()
                    ->where('is_for_sale', true)
                    ->where('stock_quantity', '>', 0)
                    ->whereIn('type', self::PRODUCT_UPGRADE_TYPES)
                    ->orderBy('type')
                    ->orderBy('name')
                    ->get()
                    ->groupBy('type')
                : collect(),
            'relatedProducts' => InventoryPart::query()
                ->where('is_for_sale', true)
                ->where('stock_quantity', '>', 0)
                ->where('id', '<>', $product->id)
                ->where('type', $product->type)
                ->orderBy('name')
                ->limit(4)
                ->get(),
        ]);
    }

    public function customPcBuilder(): View
    {
        return $this->customPcBuilderView();
    }

    public function editCustomPcBuilderDraft(CustomPcBuildDraft $draft): View
    {
        abort_if($draft->listed_inventory_part_id !== null, 409, 'This build draft has already been listed in the shop.');

        return $this->customPcBuilderView($draft);
    }

    private function customPcBuilderView(?CustomPcBuildDraft $draft = null): View
    {
        $componentTypes = [
            ...array_slice($this->customPcBuilderComponentTypes(), 0, 10),
            'laptop',
            'peripheral',
        ];
        $additionalComponentTypes = ['other'];
        $selectedPartIds = collect(session()->getOldInput('items', $draft?->form_data['items'] ?? []))
            ->filter(fn (mixed $item): bool => is_array($item))
            ->pluck('custom_pc_component_id')
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->unique()
            ->values();

        return view('shop.custom-pc-builder', [
            'components' => CustomPcComponent::query()
                ->with('suppliers:id,name')
                ->whereIn('id', $selectedPartIds)
                ->get()
                ->groupBy('type'),
            'componentTypes' => array_intersect_key(InventoryPart::TYPES, array_flip($componentTypes)),
            'additionalComponentTypes' => array_intersect_key(InventoryPart::TYPES, array_flip($additionalComponentTypes)),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'componentSearchUrl' => route('shop.custom-pc-builder.components'),
            'componentStoreUrl' => route('shop.custom-pc-builder.components.store'),
            'taxRate' => config('billing.tax_rate', 6),
            'draft' => $draft,
        ]);
    }

    public function customPcBuilderDrafts(): View
    {
        $drafts = CustomPcBuildDraft::query()
            ->with(['user:id,name', 'listedInventoryPart:id,name'])
            ->latest('updated_at')
            ->paginate(20);
        $componentIds = $drafts->getCollection()
            ->flatMap(fn (CustomPcBuildDraft $draft): array => collect($draft->form_data['items'] ?? [])
                ->pluck('custom_pc_component_id')
                ->filter()
                ->all())
            ->unique()
            ->values();

        return view('shop.custom-pc-builder-drafts', [
            'drafts' => $drafts,
            'components' => CustomPcComponent::query()
                ->whereIn('id', $componentIds)
                ->pluck('name', 'id'),
        ]);
    }

    public function storeCustomPcBuilderDraft(Request $request): RedirectResponse
    {
        $data = $this->validateCustomPcBuilderDraft($request);
        $draft = CustomPcBuildDraft::query()->create([
            'user_id' => $request->user()->id,
            'build_name' => $data['build_name'] ?? null,
            'intended_use' => $data['intended_use'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
            'form_data' => $data,
        ]);

        return redirect()->route('shop.custom-pc-builder.drafts.index')
            ->with('success', 'Custom PC build draft saved.');
    }

    public function listCustomPcBuildInShop(Request $request, CustomPcBuildDraft $draft): RedirectResponse
    {
        abort_if($draft->listed_inventory_part_id !== null, 409, 'This build draft has already been listed in the shop.');

        $data = Validator::make($draft->form_data, $this->customPcBuilderDraftRules())->validate();
        if (! filled($data['build_name'] ?? null)) {
            throw ValidationException::withMessages([
                'build_name' => 'Enter a build name before listing it in the shop.',
            ]);
        }

        $lines = collect($data['items'] ?? [])
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['custom_pc_component_id'] ?? null))
            ->values();
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Select at least one component before listing this build.',
            ]);
        }

        foreach ($lines as $index => $line) {
            foreach (['quantity', 'unit_cost', 'unit_price'] as $field) {
                if (! filled($line[$field] ?? null)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.{$field}" => 'Complete the quantity, cost, and customer price for every selected component.',
                    ]);
                }
            }
        }

        $components = CustomPcComponent::query()
            ->whereIn('id', $lines->pluck('custom_pc_component_id'))
            ->get()
            ->keyBy('id');
        $subtotal = round($lines->sum(fn (array $line): float => (int) $line['quantity'] * (float) $line['unit_price']), 2);
        $costTotal = round($lines->sum(fn (array $line): float => (int) $line['quantity'] * (float) $line['unit_cost']), 2);
        $discount = (float) ($data['discount_amount'] ?? 0);
        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Discount cannot exceed the subtotal.',
            ]);
        }

        $taxRate = (float) ($data['tax_rate'] ?? config('billing.tax_rate', 6));
        $taxableSubtotal = $subtotal - $discount;
        $sellingPrice = round($taxableSubtotal + round($taxableSubtotal * $taxRate / 100, 2), 2);
        if ($sellingPrice <= 0 || $sellingPrice > 9999999999.99 || $costTotal > 9999999999.99) {
            throw ValidationException::withMessages([
                'items' => 'The build must have a positive shop price and totals within the supported price limit.',
            ]);
        }

        $descriptionLines = ['Custom PC build'];
        if (filled($data['intended_use'] ?? null)) {
            $descriptionLines[] = 'Intended use: '.$data['intended_use'];
        }
        $buildGroups = $lines->groupBy('build_group')->values();
        foreach ($buildGroups as $buildIndex => $buildLines) {
            $descriptionLines[] = '';
            $isLaptop = $buildLines->contains(fn (array $line): bool => (
                (string) ($components->get($line['custom_pc_component_id'])?->type ?? '') === 'laptop'
            ));
            $descriptionLines[] = ($isLaptop ? 'Laptop ' : 'PC ').($buildIndex + 1);
            foreach ($buildLines as $line) {
                $component = $components->get($line['custom_pc_component_id']);
                $descriptionLines[] = sprintf(
                    '%d x %s: %s',
                    (int) $line['quantity'],
                    InventoryPart::TYPES[$component->type] ?? $component->type,
                    $component->name,
                );
            }
        }
        $description = implode("\n", $descriptionLines);
        if (Str::length($description) > 2000) {
            throw ValidationException::withMessages([
                'items' => 'The component list is too long to use as a shop description. Remove some components and try again.',
            ]);
        }

        $product = DB::transaction(function () use ($data, $description, $costTotal, $sellingPrice, $request, $draft): InventoryPart {
            $lockedDraft = CustomPcBuildDraft::query()->lockForUpdate()->findOrFail($draft->id);
            abort_if($lockedDraft->listed_inventory_part_id !== null, 409, 'This build draft has already been listed in the shop.');

            $product = InventoryPart::query()->create([
                'name' => $data['build_name'],
                'sku' => 'CUSTOM-PC-'.Str::upper((string) Str::uuid()),
                'type' => 'ready_built_pc',
                'description' => $description,
                'cost_price' => $costTotal,
                'selling_price' => $sellingPrice,
                'is_for_sale' => true,
                'stock_quantity' => 1,
                'reorder_level' => 0,
            ]);
            $product->movements()->create([
                'user_id' => $request->user()->id,
                'type' => 'received',
                'quantity_change' => 1,
                'quantity_after' => 1,
                'note' => 'Custom PC build listed in the shop.',
            ]);
            $lockedDraft->update(['listed_inventory_part_id' => $product->id]);

            return $product;
        });

        return redirect()->route('shop.products.show', $product)
            ->with('success', 'Custom PC build listed in the shop.');
    }

    public function updateCustomPcBuilderDraft(Request $request, CustomPcBuildDraft $draft): RedirectResponse
    {
        abort_if($draft->listed_inventory_part_id !== null, 409, 'This build draft has already been listed in the shop.');

        $data = $this->validateCustomPcBuilderDraft($request);
        $draft->update([
            'build_name' => $data['build_name'] ?? null,
            'intended_use' => $data['intended_use'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
            'form_data' => $data,
        ]);

        return redirect()->route('shop.custom-pc-builder.drafts.index')
            ->with('success', 'Custom PC build draft updated.');
    }

    public function destroyCustomPcBuilderDraft(CustomPcBuildDraft $draft): RedirectResponse
    {
        $draft->delete();

        return redirect()->route('shop.custom-pc-builder.drafts.index')
            ->with('success', 'Custom PC build draft deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomPcBuilderDraft(Request $request): array
    {
        return $request->validate($this->customPcBuilderDraftRules());
    }

    /**
     * @return array<string, mixed>
     */
    private function customPcBuilderDraftRules(): array
    {
        return [
            'device_type' => ['nullable', 'string', 'in:pc,laptop'],
            'device_types' => ['nullable', 'array', 'max:50'],
            'device_types.*' => ['nullable', 'string', 'in:pc,laptop'],
            'build_name' => ['nullable', 'string', 'max:255'],
            'intended_use' => ['nullable', 'string', 'max:1000'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:64'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'device_details' => ['nullable', 'array', 'max:50'],
            'device_details.*.brand' => ['nullable', 'string', 'max:100'],
            'device_details.*.model' => ['nullable', 'string', 'max:150'],
            'device_details.*.specifications' => ['nullable', 'string', 'max:1000'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.custom_pc_component_id' => ['nullable', 'integer', 'exists:custom_pc_components,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'items.*.component_type' => ['nullable', 'string', 'max:50'],
            'items.*.build_group' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function customPcBuilderParts(): View
    {
        return view('shop.custom-pc-builder-parts', [
            'componentTypes' => array_intersect_key(
                InventoryPart::TYPES,
                array_flip($this->customPcBuilderComponentTypes()),
            ),
            'componentSearchUrl' => route('shop.custom-pc-builder.components'),
            'componentStoreUrl' => route('shop.custom-pc-builder.components.store'),
            'componentUpdateUrl' => route('shop.custom-pc-builder.components.update', ['part' => '__PART__']),
            'componentDeleteUrl' => route('shop.custom-pc-builder.components.destroy', ['part' => '__PART__']),
        ]);
    }

    public function customPcBuilderComponents(Request $request): JsonResponse
    {
        $supplierFilters = [
            'all',
            'assigned',
            'unassigned',
            ...Supplier::query()->pluck('id')->map(fn (int $id): string => (string) $id)->all(),
        ];
        $filters = $request->validate([
            'category' => ['nullable', Rule::in($this->customPcBuilderComponentTypes())],
            'search' => ['nullable', 'string', 'max:100'],
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'gte:price_min'],
            'supplier' => ['nullable', Rule::in($supplierFilters)],
            'ram_speed' => ['nullable', 'string', 'max:80'],
            'ram_capacity' => ['nullable', 'string', 'max:80'],
            'gpu_memory' => ['nullable', 'string', 'max:80'],
            'cpu_socket' => ['nullable', 'string', 'max:80'],
            'cpu_cores' => ['nullable', 'string', 'max:80'],
            'motherboard_socket' => ['nullable', 'string', 'max:80'],
            'motherboard_memory' => ['nullable', 'string', 'max:80'],
            'storage_capacity' => ['nullable', 'string', 'max:80'],
            'storage_interface' => ['nullable', 'string', 'max:80'],
            'power_wattage' => ['nullable', 'string', 'max:80'],
            'power_form_factor' => ['nullable', 'string', 'max:80'],
            'case_form_factor' => ['nullable', 'string', 'max:80'],
            'cooling_socket' => ['nullable', 'string', 'max:80'],
            'cooling_type' => ['nullable', 'string', 'max:80'],
            'operating_system_license' => ['nullable', 'string', 'max:80'],
            'software_license' => ['nullable', 'string', 'max:80'],
            'peripheral_connector' => ['nullable', 'string', 'max:80'],
            'other_specification' => ['nullable', 'string', 'max:80'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = CustomPcComponent::query()
            ->with(['suppliers:id,name', 'marketplaceLinks'])
            ->whereIn('type', $this->customPcBuilderComponentTypes())
            ->when($filters['category'] ?? null, fn (Builder $parts, string $type) => $parts->where('type', $type))
            ->when($filters['search'] ?? null, function (Builder $parts, string $search): void {
                $parts->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%');
                });
            })
            ->when(isset($filters['price_min']), fn (Builder $parts) => $parts->where('selling_price', '>=', $filters['price_min']))
            ->when(isset($filters['price_max']), fn (Builder $parts) => $parts->where('selling_price', '<=', $filters['price_max']))
            ->when(($filters['category'] ?? null) === 'ram' && filled($filters['ram_speed'] ?? null), fn (Builder $parts) => $parts->where('description', 'like', '%'.$filters['ram_speed'].'%'))
            ->when(($filters['category'] ?? null) === 'ram' && filled($filters['ram_capacity'] ?? null), fn (Builder $parts) => $parts->where('description', 'like', '%'.$filters['ram_capacity'].'%'))
            ->when(($filters['category'] ?? null) === 'gpu' && filled($filters['gpu_memory'] ?? null), fn (Builder $parts) => $parts->where('description', 'like', '%'.$filters['gpu_memory'].'%'));

        $specificationFilters = [
            'cpu' => ['cpu_socket', 'cpu_cores'],
            'motherboard' => ['motherboard_socket', 'motherboard_memory'],
            'storage' => ['storage_capacity', 'storage_interface'],
            'power_supply' => ['power_wattage', 'power_form_factor'],
            'case' => ['case_form_factor'],
            'cooling' => ['cooling_socket', 'cooling_type'],
            'operating_system' => ['operating_system_license'],
            'software' => ['software_license'],
            'peripheral' => ['peripheral_connector'],
            'other' => ['other_specification'],
        ];
        foreach ($specificationFilters as $type => $filterNames) {
            foreach ($filterNames as $filterName) {
                if (($filters['category'] ?? null) === $type && filled($filters[$filterName] ?? null)) {
                    $query->where('description', 'like', '%'.$filters[$filterName].'%');
                }
            }
        }

        $supplierFilter = $filters['supplier'] ?? 'all';
        if ($supplierFilter === 'assigned') {
            $query->whereHas('suppliers');
        } elseif ($supplierFilter === 'unassigned') {
            $query->whereDoesntHave('suppliers');
        } elseif ($supplierFilter !== 'all') {
            $supplierId = (int) $supplierFilter;
            $query->whereHas('suppliers', fn (Builder $suppliers) => $suppliers->whereKey($supplierId));
        }

        $parts = $query
            ->orderBy('name')
            ->paginate(25)
            ->through(function (CustomPcComponent $part): array {
                $suppliers = $part->suppliers;
                $suppliers = $suppliers->sortBy('name')->values();

                return [
                    'id' => $part->id,
                    'name' => $part->name,
                    'sku' => $part->sku,
                    'type' => $part->type,
                    'description' => $part->description,
                    'stock_quantity' => null,
                    'cost_price' => (float) $part->cost_price,
                    'selling_price' => (float) $part->selling_price,
                    'catalog_price' => $part->catalog_price === null ? null : (float) $part->catalog_price,
                    'catalog_currency' => $part->catalog_currency,
                    'supplier' => $suppliers->pluck('name')->implode(', ') ?: null,
                    'supplier_ids' => $suppliers->pluck('id')->values(),
                    'supplier_offers' => $suppliers->map(fn (Supplier $supplier): array => [
                        'id' => $supplier->id,
                        'name' => $supplier->name,
                        'shop_url' => $supplier->shopee_shop_url,
                        'product_url' => $supplier->pivot?->shopee_product_url,
                        'cost_price' => $supplier->pivot?->cost_price === null ? null : (float) $supplier->pivot->cost_price,
                        'unit_price' => $supplier->pivot?->unit_price === null ? null : (float) $supplier->pivot->unit_price,
                    ])->values(),
                    'marketplace_links' => $part->marketplaceLinks->map(fn (CustomPcMarketplaceLink $link): array => [
                        'id' => $link->id,
                        'marketplace' => $link->marketplace,
                        'url' => $link->url,
                        'category' => $link->category,
                    ])->values(),
                    'socket' => $part->specification('Socket'),
                    'specifications' => $part->specifications(),
                ];
            });

        return response()->json([
            'data' => $parts->items(),
            'meta' => [
                'current_page' => $parts->currentPage(),
                'last_page' => $parts->lastPage(),
                'total' => $parts->total(),
            ],
        ]);
    }

    public function storeCustomPcBuilderComponent(Request $request): JsonResponse
    {
        $componentTypes = $this->customPcBuilderComponentTypes();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', 'unique:custom_pc_components,sku'],
            'type' => ['required', Rule::in($componentTypes)],
            'description' => ['nullable', 'string', 'max:5000'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'selling_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);
        $data['cost_price'] = $data['cost_price'] ?? 0;
        $data['selling_price'] = $data['selling_price'] ?? 0;
        $part = CustomPcComponent::query()->create($data);

        return response()->json([
            'id' => $part->id,
            'name' => $part->name,
            'sku' => $part->sku,
            'type' => $part->type,
            'description' => $part->description,
            'stock_quantity' => null,
            'cost_price' => (float) $part->cost_price,
            'selling_price' => (float) $part->selling_price,
            'catalog_price' => null,
            'catalog_currency' => null,
            'supplier' => null,
            'supplier_ids' => [],
            'supplier_offers' => [],
            'socket' => $part->specification('Socket'),
            'specifications' => $part->specifications(),
        ], 201);
    }

    public function updateCustomPcBuilderComponent(Request $request, CustomPcComponent $part): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('custom_pc_components', 'sku')->ignore($part->id)],
            'type' => ['required', Rule::in($this->customPcBuilderComponentTypes())],
            'description' => ['nullable', 'string', 'max:5000'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);
        $part->update($data);
        $part->load('suppliers:id,name');

        return response()->json([
            'message' => 'Builder catalogue part updated.',
            'part' => [
                'id' => $part->id,
                'name' => $part->name,
                'sku' => $part->sku,
                'type' => $part->type,
                'description' => $part->description,
                'cost_price' => (float) $part->cost_price,
                'selling_price' => (float) $part->selling_price,
                'supplier' => $part->suppliers->pluck('name')->implode(', '),
                'socket' => $part->specification('Socket'),
                'specifications' => $part->specifications(),
            ],
        ]);
    }

    public function destroyCustomPcBuilderComponent(CustomPcComponent $part): JsonResponse
    {
        if ($part->billingItems()->exists()) {
            return response()->json([
                'message' => 'This part is used by a quotation or invoice and cannot be deleted.',
            ], 422);
        }

        $part->delete();

        return response()->json(['message' => 'Builder catalogue part deleted.']);
    }

    public function storeCustomPcBuilderSupplier(Request $request, CustomPcComponent $part): JsonResponse
    {
        abort_unless(in_array($part->type, $this->customPcBuilderComponentTypes(), true), 404);

        $supplierType = $request->input('supplier_type', 'shopee');
        $request->merge(['supplier_type' => $supplierType]);
        $shopUrlRules = $supplierType === 'shopee'
            ? ['required', 'url:http,https', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! $this->isShopeeUrl($value)) {
                    $fail('The shop account URL must be a Shopee link.');
                }
            }]
            : ['prohibited'];
        $productUrlRules = $supplierType === 'shopee'
            ? ['required', 'url:http,https', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! $this->isShopeeUrl($value)) {
                    $fail('The product URL must be a Shopee link.');
                }
            }]
            : ['prohibited'];
        $shopData = $request->validate([
            'supplier_type' => ['required', Rule::in(['shopee', 'other'])],
            'shopee_shop_url' => $shopUrlRules,
            'shopee_product_url' => $productUrlRules,
        ]);
        $shopUrl = $supplierType === 'shopee' ? rtrim($shopData['shopee_shop_url'], '/') : null;
        $shopUrlHash = $shopUrl ? hash('sha256', $shopUrl) : null;
        $existingSupplier = $shopUrlHash
            ? Supplier::query()->where('shopee_shop_url_hash', $shopUrlHash)->first()
            : null;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers', 'name')->ignore($existingSupplier?->id)],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $supplier = $existingSupplier ?? new Supplier;
        $supplier->fill([
            'name' => $data['name'],
            'shopee_shop_url' => $shopUrl,
            'shopee_shop_url_hash' => $shopUrlHash,
        ]);
        foreach (['contact_name', 'email', 'phone', 'website', 'notes'] as $field) {
            if (filled($data[$field] ?? null)) {
                $supplier->{$field} = $data[$field];
            }
        }
        $supplier->save();

        $part->suppliers()->syncWithoutDetaching([
            $supplier->id => [
                'shopee_product_url' => $shopData['shopee_product_url'] ?? null,
                'cost_price' => $data['cost_price'],
                'unit_price' => $data['unit_price'],
            ],
        ]);
        $suppliers = $part->suppliers()->get(['suppliers.id', 'suppliers.name']);
        $suppliers = $suppliers->sortBy('name')->values();

        return response()->json([
            'supplier' => [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'type' => $supplierType,
                'shopee_shop_url' => $supplier->shopee_shop_url,
                'cost_price' => (float) $data['cost_price'],
                'unit_price' => (float) $data['unit_price'],
            ],
            'part_id' => $part->id,
            'supplier_ids' => $suppliers->pluck('id')->values(),
            'suppliers' => $suppliers->pluck('name')->implode(', '),
        ], 201);
    }

    public function storeCustomPcBuilderMarketplaceLink(Request $request, CustomPcComponent $part): JsonResponse
    {
        abort_unless(in_array($part->type, $this->customPcBuilderComponentTypes(), true), 404);

        $data = $request->validate([
            'marketplace' => ['required', Rule::in(['shopee', 'lazada', 'tiktok_shop', 'other'])],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'category' => ['nullable', Rule::in($this->customPcBuilderComponentTypes())],
        ]);

        $link = $part->marketplaceLinks()->create($data);

        return response()->json([
            'message' => 'Marketplace link added to the builder component.',
            'link' => [
                'id' => $link->id,
                'marketplace' => $link->marketplace,
                'url' => $link->url,
                'category' => $link->category,
            ],
        ], 201);
    }

    private function isShopeeUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host)
            && (strcasecmp($host, 'shope.ee') === 0
                || preg_match('/(^|\.)shopee\.(com(\.[a-z]{2})?|[a-z]{2,3})$/i', $host) === 1);
    }

    public function productsDatatable(Request $request)
    {
        return DataTables::eloquent(DataTableQueryBuilder::for(
            InventoryPart::query(),
            $request,
            [
                'name' => AllowedFilter::partial('name'),
                'sku' => AllowedFilter::partial('sku'),
                'type' => AllowedFilter::exact('type'),
                'sale' => AllowedFilter::callback('sale', function (Builder $parts, string $value): void {
                    if ($value === 'yes') {
                        $parts->where('is_for_sale', true);
                    } elseif ($value === 'no') {
                        $parts->where('is_for_sale', false);
                    }
                }),
            ],
        ))
            ->addColumn('product', function (InventoryPart $part): string {
                $image = $part->images[0] ?? null;
                $thumbnail = filled($image)
                    ? sprintf(
                        '<img class="rounded object-fit-cover" src="%s" alt="%s" style="width:3.5rem;height:3.5rem;" loading="lazy">',
                        e(Storage::disk('public')->url($image)),
                        e($part->name),
                    )
                    : '<span class="d-flex align-items-center justify-content-center rounded bg-body-tertiary text-primary flex-shrink-0" style="width:3.5rem;height:3.5rem"><i class="bi bi-box2" aria-hidden="true"></i></span>';

                return sprintf(
                    '<div class="d-flex align-items-center gap-3">%s<div><a class="fw-semibold text-body text-decoration-none" href="%s">%s</a><div class="small text-body-secondary">%s</div></div></div>',
                    $thumbnail,
                    e(route('shop.products.show', $part)),
                    e($part->name),
                    e($part->sku ?: 'No SKU'),
                );
            })
            ->addColumn('category', fn (InventoryPart $part): string => e(InventoryPart::TYPES[$part->type] ?? $part->type))
            ->editColumn('stock_quantity', fn (InventoryPart $part): string => sprintf(
                '<span class="text-%s fw-semibold">%d</span>',
                $part->stock_quantity > 0 ? ($part->stock_quantity <= $part->reorder_level ? 'warning' : 'success') : 'danger',
                $part->stock_quantity,
            ))
            ->editColumn('selling_price', fn (InventoryPart $part): string => 'RM '.number_format((float) $part->selling_price, 2))
            ->addColumn('sale_status', fn (InventoryPart $part): string => sprintf(
                '<span class="badge text-bg-%s">%s</span>',
                $part->is_for_sale ? 'success' : 'secondary',
                $part->is_for_sale ? 'Listed' : 'Hidden',
            ))
            ->addColumn('actions', fn (InventoryPart $part): string => sprintf(
                '<div class="d-flex flex-wrap gap-1"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#shop-stock-modal" data-stock-action="%s" data-stock-name="%s" data-stock-current="%d"><i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Adjust stock</button><a class="btn btn-sm btn-falcon-default" href="%s" aria-label="Edit %s"><i class="bi bi-pencil" aria-hidden="true"></i></a><form method="POST" action="%s" onsubmit="return confirm(\'Delete this shop product? This cannot be undone.\');" class="d-inline">%s<input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete %s"><i class="bi bi-trash" aria-hidden="true"></i></button></form></div>',
                e(route('shop.products.stock', $part)),
                e($part->name),
                $part->stock_quantity,
                e(route('shop.products.edit', $part)),
                e($part->name),
                e(route('shop.products.destroy', $part)),
                csrf_field(),
                e($part->name),
            ))
            ->rawColumns(['product', 'stock_quantity', 'sale_status', 'actions'])
            ->toJson();
    }

    private function productListingQuery(Request $request, bool $forSaleOnly): Builder
    {
        $filters = $this->productListingFilters($request);
        $query = InventoryPart::query();
        if ($forSaleOnly) {
            $query->where('is_for_sale', true)->where('stock_quantity', '>', 0);
        } elseif ($filters['sale'] === 'yes') {
            $query->where('is_for_sale', true);
        } elseif ($filters['sale'] === 'no') {
            $query->where('is_for_sale', false);
        }
        if ($filters['search'] !== '') {
            $query->where(function (Builder $parts) use ($filters): void {
                $parts->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('sku', 'like', '%'.$filters['search'].'%')
                    ->orWhere('description', 'like', '%'.$filters['search'].'%');
            });
        }
        if ($filters['type'] !== '' && array_key_exists($filters['type'], InventoryPart::TYPES)) {
            $query->where('type', $filters['type']);
        }

        return match ($filters['sort']) {
            'price-low' => $query->orderBy('selling_price')->orderBy('name'),
            'price-high' => $query->orderByDesc('selling_price')->orderBy('name'),
            'name' => $query->orderBy('name'),
            'newest' => $query->latest(),
            default => $query->orderBy('name'),
        };
    }

    private function productListingFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'type' => (string) $request->query('type', ''),
            'sale' => (string) $request->query('sale', ''),
            'sort' => (string) $request->query('sort', 'name'),
        ];
    }

    public function createProduct(Request $request): View
    {
        $product = new InventoryPart(['type' => 'other', 'stock_quantity' => 0, 'reorder_level' => 0]);

        return view('shop.products.form', [
            'product' => $product,
            'editing' => false,
            'types' => InventoryPart::TYPES,
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'selectedUpgradeOptions' => $this->selectedProductUpgradeOptions($request, $product),
        ]);
    }

    public function productUpgradeOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $search = trim($data['q']);

        $results = InventoryPart::query()
            ->where('supplier_id', $data['supplier_id'])
            ->where('is_for_sale', true)
            ->where('stock_quantity', '>', 0)
            ->whereIn('type', self::PRODUCT_UPGRADE_TYPES)
            ->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%');
            })
            ->orderBy('type')
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name', 'sku', 'type', 'selling_price'])
            ->map(fn (InventoryPart $part): array => [
                'id' => $part->id,
                'text' => sprintf(
                    '%s · %s · RM %s',
                    $part->name,
                    InventoryPart::TYPES[$part->type] ?? $part->type,
                    number_format((float) $part->selling_price, 2),
                ),
            ])
            ->values();

        return response()->json(['results' => $results]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $openingStock = $data['stock_quantity'];
        $upgradeOptionIds = $data['upgrade_option_ids'] ?? [];
        unset($data['stock_quantity'], $data['images'], $data['remove_images'], $data['upgrade_option_ids']);
        $data['is_for_sale'] = $request->boolean('is_for_sale');
        $data['type'] ??= 'other';

        $product = DB::transaction(function () use ($data, $openingStock, $upgradeOptionIds, $request): InventoryPart {
            $product = InventoryPart::query()->create([...$data, 'stock_quantity' => $openingStock]);
            $product->upgradeOptions()->sync($upgradeOptionIds);
            if ($openingStock > 0) {
                $product->movements()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'received',
                    'quantity_change' => $openingStock,
                    'quantity_after' => $openingStock,
                    'note' => 'Opening stock for shop product.',
                ]);
            }

            return $product;
        });
        $this->updateProductImages($product, $request);

        return redirect()->route('shop.products.index')->with('success', 'Shop product added.');
    }

    public function showProduct(InventoryPart $product): View
    {
        $product->load('supplier');

        return view('shop.products.show', compact('product'));
    }

    public function beginProductPurchase(Request $request, InventoryPart $product): RedirectResponse
    {
        abort_unless($product->is_for_sale && $product->stock_quantity > 0, 404);
        $cart = $request->session()->get(self::CART_KEY, []);
        $quantity = (int) ($cart[$product->id] ?? 0) + 1;
        if ($quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$product->stock_quantity} of {$product->name} are currently in stock.",
            ]);
        }
        unset($cart[$product->id]);
        $cart[$product->id] = $quantity;
        $request->session()->put(self::CART_KEY, $cart);

        return redirect()->route('shop.cart')->with('success', 'Product added to cart.');
    }

    public function editProduct(InventoryPart $product, Request $request): View
    {
        return view('shop.products.form', [
            'product' => $product,
            'editing' => true,
            'types' => InventoryPart::TYPES,
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'selectedUpgradeOptions' => $this->selectedProductUpgradeOptions($request, $product),
        ]);
    }

    public function updateProduct(Request $request, InventoryPart $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product);
        $upgradeOptionIds = $data['upgrade_option_ids'] ?? [];
        unset($data['stock_quantity'], $data['images'], $data['remove_images'], $data['upgrade_option_ids']);
        $data['is_for_sale'] = $request->boolean('is_for_sale');
        $data['type'] ??= $product->type;
        $product->update($data);
        $product->upgradeOptions()->sync($upgradeOptionIds);
        $this->updateProductImages($product, $request);

        return redirect()->route('shop.products.show', $product)->with('success', 'Shop product updated.');
    }

    public function destroyProduct(InventoryPart $product): RedirectResponse
    {
        $name = $product->name;
        $product->upgradeOptions()->detach();
        $product->delete();

        return redirect()->route('shop.products.index')
            ->with('success', 'Shop product '.$name.' deleted.');
    }

    public function adjustProductStock(Request $request, InventoryPart $product, InventoryStock $stock): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:receive,use'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'view' => ['required', 'in:list,grid'],
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(array_keys(InventoryPart::TYPES))],
            'sale' => ['nullable', Rule::in(['yes', 'no'])],
            'sort' => ['nullable', Rule::in(['name', 'newest', 'price-low', 'price-high'])],
        ]);

        if ($data['direction'] === 'receive') {
            $stock->receive($product, $request->user(), $data['quantity'], $data['note'] ?? 'Manual stock receipt');
        } else {
            $stock->use($product, $request->user(), $data['quantity'], $data['note'] ?? 'Manual stock adjustment');
        }

        $filters = array_filter([
            'search' => $data['search'] ?? null,
            'type' => $data['type'] ?? null,
            'sale' => $data['sale'] ?? null,
            'sort' => $data['sort'] ?? null,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        return redirect()
            ->route('shop.products.index', [...$filters, 'view' => $data['view']])
            ->with('success', 'Stock quantity updated.');
    }

    public function cart(Request $request): View
    {
        $cart = $this->cartProducts($request);

        return view('shop.cart', [
            'cart' => $cart,
            'subtotal' => $cart->sum(fn (array $row): float => $row['price'] * $row['quantity']),
        ]);
    }

    public function addToCart(Request $request, InventoryPart $product): RedirectResponse|JsonResponse
    {
        abort_unless($product->is_for_sale, 404);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'upgrade_ids' => ['nullable', 'array', 'max:4'],
            'upgrade_ids.*' => ['nullable', 'integer', 'distinct', 'exists:inventory_parts,id'],
        ]);
        $cart = $request->session()->get(self::CART_KEY, []);
        $quantityToAdd = (int) $data['quantity'];
        $quantity = (int) ($cart[$product->id] ?? 0) + $quantityToAdd;
        if ($quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$product->stock_quantity} of {$product->name} are currently in stock.",
            ]);
        }

        $upgradeIds = array_map(
            'intval',
            array_values(array_filter($data['upgrade_ids'] ?? [], fn (mixed $id): bool => filled($id))),
        );
        if ($upgradeIds !== [] && $product->type !== 'ready_built_pc') {
            throw ValidationException::withMessages([
                'upgrade_ids' => 'Upgrade options are only available for ready-built PCs.',
            ]);
        }

        $upgrades = collect();
        if ($upgradeIds !== []) {
            $upgrades = $product->upgradeOptions()
                ->whereIn('id', $upgradeIds)
                ->where('is_for_sale', true)
                ->whereIn('type', ['cpu', 'gpu', 'ram', 'storage'])
                ->where('stock_quantity', '>', 0)
                ->get()
                ->keyBy('id');

            if ($upgrades->count() !== count($upgradeIds)
                || $upgrades->pluck('type')->unique()->count() !== count($upgradeIds)) {
                throw ValidationException::withMessages([
                    'upgrade_ids' => 'Choose one available upgrade from each component category.',
                ]);
            }
        }

        unset($cart[$product->id]);
        $cart[$product->id] = $quantity;
        foreach ($upgrades as $upgrade) {
            $upgradeQuantity = (int) ($cart[$upgrade->id] ?? 0) + $quantityToAdd;
            if ($upgrade->stock_quantity < $upgradeQuantity) {
                throw ValidationException::withMessages([
                    'upgrade_ids' => "Only {$upgrade->stock_quantity} of {$upgrade->name} are currently in stock.",
                ]);
            }
            unset($cart[$upgrade->id]);
            $cart[$upgrade->id] = $upgradeQuantity;
        }
        $request->session()->put(self::CART_KEY, $cart);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Product added to cart.',
                'cartCount' => collect($cart)->sum(),
                'cartPreview' => $this->cartPreviewItems($cart),
            ]);
        }

        return redirect()->route('shop.cart')->with('success', 'Product added to cart.');
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);
        $cart = $request->session()->get(self::CART_KEY, []);
        foreach ($data['quantities'] as $id => $quantity) {
            $product = InventoryPart::query()
                ->where('is_for_sale', true)
                ->findOrFail($id);
            if ($quantity > $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantities.'.$id => "Only {$product->stock_quantity} of {$product->name} are currently in stock.",
                ]);
            }
            if ($quantity === 0) {
                unset($cart[$id]);
            } else {
                $cart[$id] = $quantity;
            }
        }
        $request->session()->put(self::CART_KEY, $cart);

        return redirect()->route('shop.cart')->with('success', 'Cart updated.');
    }

    public function removeFromCart(Request $request, int $product): RedirectResponse
    {
        $cart = $request->session()->get(self::CART_KEY, []);
        unset($cart[$product]);
        $request->session()->put(self::CART_KEY, $cart);

        return redirect()->route('shop.cart')->with('success', 'Product removed from cart.');
    }

    public function checkout(Request $request, ChipCollect $chip): View|RedirectResponse
    {
        $cart = $this->cartProducts($request);
        if ($cart->isEmpty()) {
            return redirect()->route('shop.public')->with('info', 'Add a product to your cart before checkout.');
        }

        $user = $request->user();

        return view('shop.checkout', [
            'cart' => $cart,
            'subtotal' => $cart->sum(fn (array $row): float => $row['price'] * $row['quantity']),
            'customer' => $this->customerForUser($user),
            'chipEnabled' => $chip->isConfigured(),
        ]);
    }

    public function placeOrder(Request $request, ChipCollect $chip, WorkspaceNotifier $notifier): RedirectResponse
    {
        abort_unless($chip->isConfigured(), 503, 'CHiP checkout is not configured for the selected mode. Set its secret key and brand ID.');
        $data = $request->validate([
            'customer_address' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $cart = $this->cartProducts($request);
        if ($cart->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Your cart is empty.');
        }

        $user = $request->user();
        if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['customer' => 'Your account needs a valid email address for CHiP checkout.']);
        }
        $customer = $this->resolveCustomerForUser($user);
        $testMode = $chip->isTestMode();

        $subtotal = round($cart->sum(fn (array $row): float => $row['price'] * $row['quantity']), 2);
        $order = DB::transaction(function () use ($cart, $customer, $data, $subtotal, $request, $user, $testMode): ShopOrder {
            $order = ShopOrder::query()->create([
                'uuid' => (string) Str::uuid(),
                'order_number' => 'TEMP-'.Str::upper(Str::random(12)),
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone,
                'customer_address' => $data['customer_address'] ?? $customer->address ?? $user->address,
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'currency' => config('services.chip.currency', 'MYR'),
                'chip_test_mode' => $testMode,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->update([
                'order_number' => 'SHOP-'.now()->format('Y').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
            ]);

            foreach ($cart as $row) {
                $product = InventoryPart::query()->lockForUpdate()->findOrFail($row['product']->id);
                if (! $product->is_for_sale || $product->stock_quantity < $row['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => "Stock changed for {$product->name}. Please review your cart.",
                    ]);
                }
                $product->decrement('stock_quantity', $row['quantity']);
                InventoryMovement::query()->create([
                    'inventory_part_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'used',
                    'quantity_change' => -$row['quantity'],
                    'quantity_after' => $product->stock_quantity,
                    'reference' => $order->order_number,
                    'note' => 'Reserved for shop order payment.',
                ]);
                $order->items()->create([
                    'inventory_part_id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $row['quantity'],
                    'unit_price' => $product->selling_price,
                    'line_total' => round((float) $product->selling_price * $row['quantity'], 2),
                ]);
            }
            $order->update(['stock_reserved' => true]);

            return $order;
        });

        try {
            $response = $chip->createPurchase([
                'client' => [
                    'email' => $order->customer_email,
                    'full_name' => $order->customer_name,
                ],
                'purchase' => [
                    'currency' => $order->currency,
                    'products' => $order->items->map(fn ($item): array => [
                        'name' => $item->name,
                        'price' => (int) round((float) $item->unit_price * 100),
                        'quantity' => $item->quantity,
                    ])->all(),
                ],
                'brand_id' => $chip->brandId($testMode),
                'reference' => $order->order_number.'-'.$order->uuid,
                'success_redirect' => route('shop.chip.return', $order->uuid),
                'failure_redirect' => route('shop.chip.return', $order->uuid),
                'success_callback' => route('webhooks.chip.shop', $order->uuid),
            ], $testMode);
        } catch (Throwable $exception) {
            $this->releaseOrderStock($order);
            $order->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            throw $exception;
        }

        $purchaseId = $response['id'] ?? null;
        $checkoutUrl = $response['checkout_url'] ?? null;
        $allowedHost = parse_url((string) config('services.chip.api_url'), PHP_URL_HOST);
        $checkoutHost = is_string($checkoutUrl) ? parse_url($checkoutUrl, PHP_URL_HOST) : null;
        if (! (
            is_string($purchaseId)
            && $purchaseId !== ''
            && is_string($checkoutUrl)
            && parse_url($checkoutUrl, PHP_URL_SCHEME) === 'https'
            && is_string($allowedHost)
            && $checkoutHost === $allowedHost
        )) {
            $this->releaseOrderStock($order);
            $order->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            abort(502, 'CHiP returned an invalid purchase response.');
        }
        $order->update([
            'provider_purchase_id' => $purchaseId,
            'checkout_url' => $checkoutUrl,
        ]);
        $notifier->notifyAdmins(
            $request->user(),
            'New shop order',
            "{$order->order_number} was placed for {$order->customer_name}.",
            route('shop.orders.show', $order),
        );
        $request->session()->forget(self::CART_KEY);

        return redirect()->away($checkoutUrl);
    }

    public function orders(): View
    {
        return view('shop.orders.index', ['statuses' => ShopOrder::STATUSES]);
    }

    public function orderStatusBoard(): RedirectResponse
    {
        return redirect()->route('shop.orders.index');
    }

    public function updateOrderTrackingNumber(Request $request, ShopOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'tracking_number' => ['nullable', 'string', 'min:3', 'max:100'],
        ]);
        $order->update([
            'tracking_number' => filled($data['tracking_number'] ?? null)
                ? trim($data['tracking_number'])
                : null,
        ]);

        return redirect()->route('shop.orders.show', $order)
            ->with('success', $order->tracking_number
                ? 'Tracking number saved. The customer can view it under My orders.'
                : 'Tracking number removed from the order.');
    }

    public function customerTracking(): View
    {
        return view('shop.tracking');
    }

    public function customerOrders(Request $request): View
    {
        $orders = ShopOrder::query()
            ->where(function (Builder $query) use ($request): void {
                $query->where('user_id', $request->user()->id)
                    ->orWhereRaw('LOWER(customer_email) = ?', [strtolower(trim($request->user()->email))]);
            })
            ->latest()
            ->paginate(10);

        return view('shop.orders.customer-index', compact('orders'));
    }

    public function customerOrder(Request $request, ShopOrder $order): View
    {
        $order = $this->customerOwnedOrder($request, $order)->load('items');

        return view('shop.orders.customer-show', compact('order'));
    }

    private function customerOwnedOrder(Request $request, ShopOrder $order): ShopOrder
    {
        $user = $request->user();
        $emailMatches = strtolower(trim($order->customer_email)) === strtolower(trim($user->email));
        abort_unless($order->user_id === $user->id || $emailMatches, 404);

        return $order;
    }

    public function ordersDatatable(Request $request)
    {
        return DataTables::eloquent(DataTableQueryBuilder::for(
            ShopOrder::query()->select('shop_orders.*'),
            $request,
            ['status' => AllowedFilter::exact('status'), 'payment_status' => AllowedFilter::exact('payment_status')],
        ))
            ->addColumn('order', fn (ShopOrder $order): string => sprintf(
                '<a class="fw-semibold" href="%s">%s</a><div class="small text-body-secondary">%s</div>',
                e(route('shop.orders.show', $order)),
                e($order->order_number),
                e($order->created_at->format('M j, Y')),
            ))
            ->addColumn('customer', fn (ShopOrder $order): string => sprintf(
                '<span class="fw-semibold">%s</span><div class="small text-body-secondary">%s</div>',
                e($order->customer_name),
                e($order->customer_email),
            ))
            ->editColumn('total', fn (ShopOrder $order): string => 'RM '.number_format((float) $order->total, 2))
            ->addColumn('status_label', fn (ShopOrder $order): string => sprintf(
                '<span class="badge text-bg-%s">%s</span>',
                $order->status === 'completed' ? 'success' : ($order->status === 'cancelled' ? 'secondary' : 'primary'),
                e(ShopOrder::STATUSES[$order->status] ?? $order->status),
            ))
            ->addColumn('payment_label', fn (ShopOrder $order): string => sprintf(
                '<span class="badge text-bg-%s">%s</span>',
                $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'failed' ? 'danger' : 'warning'),
                e(ucfirst($order->payment_status)),
            ))
            ->addColumn('actions', fn (ShopOrder $order): string => $this->orderStatusActions($order))
            ->rawColumns(['order', 'customer', 'status_label', 'payment_label', 'actions'])
            ->toJson();
    }

    public function showOrder(ShopOrder $order): View
    {
        $order->load(['customer', 'user', 'items']);

        return view('shop.orders.show', compact('order'));
    }

    public function updateOrderStatus(Request $request, ShopOrder $order, WorkspaceNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['processing', 'completed'])],
        ]);
        abort_unless($order->payment_status === 'paid', 422, 'Only paid orders can be fulfilled.');
        if ($order->status !== $data['status']) {
            $order->update(['status' => $data['status']]);
            $notifier->notifyAdmins(
                $request->user(),
                'Shop order status updated',
                "{$order->order_number} is now ".(ShopOrder::STATUSES[$order->status] ?? $order->status).'.',
                route('shop.orders.show', $order),
            );
        }

        return redirect()->route('shop.orders.index')->with('success', 'Order status updated.');
    }

    public function chipCallback(string $uuid, Request $request, ChipCollect $chip, WorkspaceNotifier $notifier): Response
    {
        $order = ShopOrder::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless($chip->verifyCallback(
            $request->getContent(),
            $request->header('X-Signature'),
            $order->chip_test_mode,
        ), 401);
        $purchaseId = $request->json('id');
        abort_unless(
            is_string($purchaseId)
            && $order->provider_purchase_id !== null
            && hash_equals($order->provider_purchase_id, $purchaseId),
            404,
        );
        $purchase = $chip->purchase($order->provider_purchase_id, $order->chip_test_mode);
        abort_unless(($purchase['id'] ?? null) === $order->provider_purchase_id, 502, 'CHiP returned a different purchase.');
        abort_unless(($purchase['status'] ?? null) === 'paid', 409, 'CHiP has not confirmed this purchase as paid.');
        $this->markOrderPaid($order, $notifier);

        return response('', Response::HTTP_OK);
    }

    public function chipReturn(string $uuid, Request $request, ChipCollect $chip, WorkspaceNotifier $notifier): RedirectResponse
    {
        $order = ShopOrder::query()->where('uuid', $uuid)->firstOrFail();
        $user = $request->user();
        if ($user->hasRole('customer')) {
            abort_unless($order->user_id === $user->id, 404);
        }
        if ($order->payment_status !== 'paid' && $order->provider_purchase_id) {
            $purchase = $chip->purchase($order->provider_purchase_id, $order->chip_test_mode);
            abort_unless(($purchase['id'] ?? null) === $order->provider_purchase_id, 502, 'CHiP returned a different purchase.');
            if (($purchase['status'] ?? null) === 'paid') {
                $this->markOrderPaid($order, $notifier);
            } elseif (in_array(($purchase['status'] ?? null), ['failed', 'cancelled', 'expired', 'error'], true)) {
                $this->releaseOrderStock($order);
                $order->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            }
        }
        $order->refresh();
        $destination = $user->hasRole('customer')
            ? route('shop.cart')
            : route('shop.orders.show', $order);

        return redirect($destination)->with(
            $order->payment_status === 'paid' ? 'success' : 'info',
            $order->payment_status === 'paid'
                ? 'CHiP confirmed the shop order payment.'
                : 'Payment has not been confirmed yet. The order will update after CHiP confirms it.',
        );
    }

    private function customerForUser(User $user): ?Customer
    {
        $email = strtolower(trim($user->email));
        if ($email === '') {
            return null;
        }

        return Customer::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->orderBy('id')
            ->first();
    }

    private function resolveCustomerForUser(User $user): Customer
    {
        return $this->customerForUser($user) ?? Customer::query()->create([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
        ]);
    }

    private function markOrderPaid(ShopOrder $order, WorkspaceNotifier $notifier): void
    {
        $updated = DB::transaction(function () use ($order): bool {
            $lockedOrder = ShopOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->payment_status === 'paid') {
                return false;
            }
            abort_unless($lockedOrder->stock_reserved, 409, 'The order stock reservation has expired.');
            $lockedOrder->update([
                'status' => 'paid',
                'payment_status' => 'paid',
                'stock_reserved' => false,
                'paid_at' => now(),
            ]);

            return true;
        });
        if ($updated) {
            $notifier->notifyAdmins(
                $order->user,
                'Shop order paid',
                "Payment was confirmed for {$order->order_number}.",
                route('shop.orders.show', $order),
            );
        }
    }

    private function orderStatusActions(ShopOrder $order): string
    {
        if ($order->payment_status !== 'paid') {
            return '<span class="small text-body-secondary">Awaiting payment</span>';
        }

        $options = collect(['processing' => 'Processing', 'completed' => 'Completed'])
            ->map(fn (string $label, string $status): string => sprintf(
                '<option value="%s" %s>%s</option>',
                e($status),
                $order->status === $status ? 'selected' : '',
                e($label),
            ))
            ->implode('');

        return sprintf(
            '<form method="POST" action="%s" class="d-flex gap-2"><input type="hidden" name="_token" value="%s"><input type="hidden" name="_method" value="PATCH"><label class="visually-hidden" for="shop-order-status-%d">Update status for %s</label><select class="form-select form-select-sm" id="shop-order-status-%d" name="status">%s</select><button class="btn btn-sm btn-outline-primary flex-shrink-0" type="submit">Save</button></form>',
            e(route('shop.orders.status', $order)),
            e(csrf_token()),
            $order->id,
            e($order->order_number),
            $order->id,
            $options,
        );
    }

    private function releaseOrderStock(ShopOrder $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = ShopOrder::query()->lockForUpdate()->findOrFail($order->id);
            if (! $lockedOrder->stock_reserved || $lockedOrder->payment_status === 'paid') {
                return;
            }
            $lockedOrder->load('items');
            foreach ($lockedOrder->items as $item) {
                if (! $item->inventory_part_id) {
                    continue;
                }
                $product = InventoryPart::withTrashed()->lockForUpdate()->find($item->inventory_part_id);
                if (! $product) {
                    continue;
                }
                $product->increment('stock_quantity', $item->quantity);
                InventoryMovement::query()->create([
                    'inventory_part_id' => $product->id,
                    'user_id' => $lockedOrder->user_id,
                    'type' => 'received',
                    'quantity_change' => $item->quantity,
                    'quantity_after' => $product->stock_quantity,
                    'reference' => $lockedOrder->order_number,
                    'note' => 'Released reservation for failed shop order.',
                ]);
            }
            $lockedOrder->update(['stock_reserved' => false]);
        });
    }

    private function cartProducts(Request $request)
    {
        $cart = $request->session()->get(self::CART_KEY, []);

        return InventoryPart::query()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->mapWithKeys(fn (InventoryPart $product): array => [
                $product->id => [
                    'product' => $product,
                    'quantity' => (int) $cart[$product->id],
                    'price' => (float) $product->selling_price,
                    'available' => $product->stock_quantity,
                ],
            ]);
    }

    private function cartPreviewItems(array $cart): array
    {
        $latestProductIds = array_reverse(array_slice(array_keys($cart), -3));
        if ($latestProductIds === []) {
            return [];
        }

        $products = InventoryPart::query()
            ->whereIn('id', $latestProductIds)
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($latestProductIds as $productId) {
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }

            $quantity = (int) ($cart[$productId] ?? 0);
            $unitPrice = (float) $product->selling_price;
            $items[] = [
                'id' => $product->id,
                'name' => $product->name,
                'quantity' => $quantity,
                'unitPrice' => $unitPrice,
                'lineTotal' => $unitPrice * $quantity,
                'url' => route('shop.panel.products.show', $product),
            ];
        }

        return $items;
    }

    private function validateProduct(Request $request, ?InventoryPart $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('inventory_parts', 'sku')->ignore($product?->id)],
            'type' => ['required', Rule::in(array_keys(InventoryPart::TYPES))],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', Rule::in($product?->images ?? [])],
            'upgrade_option_ids' => ['nullable', 'array', 'max:20'],
            'upgrade_option_ids.*' => ['required', 'integer', 'distinct', 'exists:inventory_parts,id'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock_quantity' => [$product ? 'nullable' : 'required', 'integer', 'min:0', 'max:10000000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        $upgradeOptionIds = array_map('intval', $data['upgrade_option_ids'] ?? []);
        if ($upgradeOptionIds !== []) {
            if ($data['type'] !== 'ready_built_pc' || empty($data['supplier_id'])) {
                throw ValidationException::withMessages([
                    'upgrade_option_ids' => 'Upgrade options require a ready-built PC with a selected supplier.',
                ]);
            }

            $eligibleUpgradeIds = InventoryPart::query()
                ->whereIn('id', $upgradeOptionIds)
                ->where('supplier_id', $data['supplier_id'])
                ->where('is_for_sale', true)
                ->where('stock_quantity', '>', 0)
                ->whereIn('type', self::PRODUCT_UPGRADE_TYPES)
                ->pluck('id')
                ->map(fn (int $id): int => $id)
                ->all();

            if (count($eligibleUpgradeIds) !== count($upgradeOptionIds)) {
                throw ValidationException::withMessages([
                    'upgrade_option_ids' => 'Choose in-stock, for-sale upgrade parts linked to the selected supplier.',
                ]);
            }
        }

        $remainingImages = array_diff($product?->images ?? [], $data['remove_images'] ?? []);
        if (count($remainingImages) + count($data['images'] ?? []) > 10) {
            throw ValidationException::withMessages([
                'images' => 'A product gallery can contain up to 10 photos.',
            ]);
        }

        return $data;
    }

    private function selectedProductUpgradeOptions(Request $request, InventoryPart $product): \Illuminate\Database\Eloquent\Collection
    {
        $ids = $request->old(
            'upgrade_option_ids',
            $product->exists ? $product->upgradeOptions()->pluck('inventory_parts.id')->all() : [],
        );

        return InventoryPart::query()
            ->whereIn('id', is_array($ids) ? $ids : [])
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'type', 'supplier_id']);
    }

    private function updateProductImages(InventoryPart $product, Request $request): void
    {
        $disk = Storage::disk('public');
        $removeImages = $request->input('remove_images', []);
        $images = array_values(array_diff($product->images ?? [], $removeImages));
        $uploadedImages = (array) $request->file('images', []);
        foreach ($removeImages as $path) {
            if (! $disk->delete($path)) {
                throw new RuntimeException("Unable to remove product image [{$path}].");
            }
        }

        foreach ($uploadedImages as $image) {
            $path = $image->store("products/{$product->id}", 'public');
            if (! is_string($path)) {
                throw new RuntimeException('Unable to store uploaded product image.');
            }
            $images[] = $path;
        }

        $product->update(['images' => $images]);
    }

    /**
     * @return list<string>
     */
    private function customPcBuilderComponentTypes(): array
    {
        return [
            'cpu',
            'gpu',
            'ram',
            'motherboard',
            'storage',
            'power_supply',
            'case',
            'cooling',
            'operating_system',
            'software',
            'peripheral',
            'laptop',
            'other',
        ];
    }
}
