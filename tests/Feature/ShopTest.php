<?php

namespace Tests\Feature;

use App\Models\BillingDocument;
use App\Models\ChipSetting;
use App\Models\Customer;
use App\Models\CustomPcBuildDraft;
use App\Models\CustomPcComponent;
use App\Models\InventoryPart;
use App\Models\ShopOrder;
use App\Models\ShopOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\WorkspaceNotification;
use App\Services\ChipCollect;
use Database\Seeders\PcPartsSeeder;
use Database\Seeders\PlannerRoleSeeder;
use Database\Seeders\ShopDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.shop.maintenance', false);
    }

    public function test_shop_maintenance_blocks_public_and_customer_purchase_routes(): void
    {
        config()->set('services.shop.maintenance', true);

        $this->get(route('shop.public'))
            ->assertServiceUnavailable()
            ->assertSee('Our shop is coming soon');

        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('shop.cart'))
            ->assertServiceUnavailable()
            ->assertSee('Our shop is coming soon');
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('data-shop-cart-button', false)
            ->assertDontSee(route('shop.cart'), false);
    }

    public function test_staff_can_delete_a_shop_product(): void
    {
        $staff = $this->staffUser();
        $product = InventoryPart::query()->create([
            'name' => 'Product to delete',
            'sku' => 'DELETE-001',
            'type' => 'other',
            'description' => 'Temporary shop product.',
            'selling_price' => 25,
            'cost_price' => 10,
            'stock_quantity' => 2,
            'is_for_sale' => true,
        ]);

        $this->actingAs($staff)
            ->delete(route('shop.products.destroy', $product))
            ->assertRedirect(route('shop.products.index'))
            ->assertSessionHas('success', 'Shop product Product to delete deleted.');

        $this->assertSoftDeleted('inventory_parts', ['id' => $product->id]);
        $this->assertNull(InventoryPart::query()->find($product->id));
    }

    public function test_self_test_checklist_is_admin_only_and_covers_priority_journeys(): void
    {
        $this->get(route('self-test.index'))->assertRedirect(route('login'));

        $this->seed(PlannerRoleSeeder::class);
        $member = User::factory()->create();
        $member->assignRole('member');
        $this->actingAs($member)->get(route('self-test.index'))->assertForbidden();

        $this->actingAs($this->staffUser())
            ->get(route('self-test.index'))
            ->assertOk()
            ->assertSee('Website self-test checklist')
            ->assertSee('Shop — browse, order, and fulfil')
            ->assertSee('Bookings — customer request to staff follow-up')
            ->assertSee('Repair tickets — intake, updates, and customer view')
            ->assertSee('Billing — quotations, invoices, payments, and receipts')
            ->assertSee('E-Invoice — MyInvois submission')
            ->assertSee('Submission test — blocked')
            ->assertSee('Projects — scope, approval, and payment')
            ->assertSee('Tasks — assignment, status, and access')
            ->assertSee('Email — inbox, sending, and settings')
            ->assertSee('Customer records and accounts')
            ->assertSee('Custom PC builds — catalogue to invoice')
            ->assertSee('Face-to-face / counter sale')
            ->assertSee('Online / customer approval')
            ->assertSee('localStorage');
    }

    public function test_shop_management_is_hidden_from_customers_and_cart_is_customer_only(): void
    {
        $this->get(route('shop.products.index'))->assertRedirect(route('login'));
        $this->get(route('shop.cart'))->assertRedirect(route('login'));

        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->get(route('shop.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('shop.custom-pc-builder'))->assertForbidden();
        $this->actingAs($customer)->get(route('shop.custom-pc-builder.drafts.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('shop.cart'))->assertOk();
        $this->actingAs($customer)->get(route('shop.orders.index'))->assertForbidden();
        $this->actingAs($this->staffUser())->get(route('shop.cart'))->assertForbidden();
    }

    public function test_custom_pc_builder_and_list_are_nested_under_shop_with_correct_breadcrumbs(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee(route('shop.custom-pc-builder.drafts.index'), false)
            ->assertSee('>Custom PC</span>', false)
            ->assertSee('>Builder</span>', false)
            ->assertSee('<li class="breadcrumb-item"><a href="'.route('shop.products.index').'">Shop</a></li>', false)
            ->assertSee('<li class="breadcrumb-item">Custom PC</li>', false)
            ->assertSee('<li class="breadcrumb-item active" aria-current="page">Builder</li>', false);

        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.index'))
            ->assertOk()
            ->assertSee(route('shop.custom-pc-builder'), false)
            ->assertSee('>List</span>', false)
            ->assertSee('>Builder</span>', false)
            ->assertSee('<li class="breadcrumb-item"><a href="'.route('shop.custom-pc-builder').'">Custom PC</a></li>', false)
            ->assertSee('<li class="breadcrumb-item active" aria-current="page">List</li>', false)
            ->assertDontSee('Plan a PC build')
            ->assertDontSee('Back to custom PC builder');
    }

    public function test_guests_can_browse_the_read_only_shop_grid_and_product_details(): void
    {
        $availablePart = InventoryPart::query()->create([
            'name' => 'Public preview graphics card',
            'sku' => 'PRIVATE-SKU-01',
            'type' => 'gpu',
            'description' => 'A graphics card for the preview catalogue.',
            'cost_price' => 400,
            'selling_price' => 650,
            'stock_quantity' => 3,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $readyBuiltPc = InventoryPart::query()->create([
            'name' => 'Ready-built gaming PC',
            'sku' => 'PC-READY-001',
            'type' => 'ready_built_pc',
            'description' => 'A ready-to-use gaming desktop PC.',
            'cost_price' => 2200,
            'selling_price' => 2899,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $hiddenPart = InventoryPart::query()->create([
            'name' => 'Internal hidden part',
            'sku' => 'INTERNAL-01',
            'type' => 'other',
            'selling_price' => 10,
            'cost_price' => 5,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => false,
        ]);
        $outOfStockPart = InventoryPart::query()->create([
            'name' => 'Unavailable preview part',
            'sku' => 'OUT-OF-STOCK-01',
            'type' => 'other',
            'selling_price' => 10,
            'cost_price' => 5,
            'stock_quantity' => 0,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->get(route('shop.public'))
            ->assertOk()
            ->assertSee('OMG Computer shop')
            ->assertSee('Public preview graphics card')
            ->assertSee('Ready-built gaming PC')
            ->assertSee('shop-product-filters')
            ->assertSee('border: 1px solid rgba(23, 32, 51, .2)', false)
            ->assertSee('data-bs-target="#shop-filter-modal"', false)
            ->assertSee('id="shop-filter-modal"', false)
            ->assertSee('id="shop-modal-search"', false)
            ->assertSee(asset('assets/img/omg/repair-pc-components.jpg'), false)
            ->assertSee(asset('assets/img/omg/ready-built-pc.jpg'), false)
            ->assertSee('Representative stock photo for Public preview graphics card. Actual product appearance may vary.')
            ->assertSee('Get a custom PC quote')
            ->assertDontSee('Add to cart')
            ->assertDontSee('List view')
            ->assertDontSee('PRIVATE-SKU-01')
            ->assertDontSee('Internal hidden part')
            ->assertDontSee('Unavailable preview part');
        $this->get(route('shop.public', ['type' => 'ready_built_pc']))
            ->assertOk()
            ->assertSee('Ready-built gaming PC')
            ->assertDontSee('Public preview graphics card');
        $this->get(route('shop.public.products.show', $availablePart))
            ->assertOk()
            ->assertSee('<meta name="description" content="A graphics card for the preview catalogue.">', false)
            ->assertSee('<link rel="canonical" href="'.route('shop.public.products.show', $availablePart).'">', false)
            ->assertSee('Product information')
            ->assertSee('A graphics card for the preview catalogue.')
            ->assertSee('RM 650.00')
            ->assertSee(asset('assets/img/omg/repair-pc-components.jpg'), false)
            ->assertDontSee('400.00')
            ->assertDontSee('PRIVATE-SKU-01')
            ->assertSee('Sign in to buy')
            ->assertSee(route('shop.products.purchase', $availablePart), false)
            ->assertSee('Get a custom PC quote')
            ->assertDontSee('Add to cart');
        $this->get(route('shop.public.products.show', $readyBuiltPc))
            ->assertOk()
            ->assertSee('Ready-built gaming PC')
            ->assertSee('Ready-built PC')
            ->assertSee(asset('assets/img/omg/ready-built-pc.jpg'), false)
            ->assertSee('RM 2,899.00')
            ->assertSee('Get a custom PC quote');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('shop.public'))
            ->assertOk()
            ->assertSee('Komponen dan PC untuk persediaan anda.')
            ->assertSee('Penapis');
        $this->withSession(['public_locale' => 'ms'])
            ->get(route('shop.public.products.show', $readyBuiltPc))
            ->assertOk()
            ->assertSee('PC siap bina');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('shop.public'))
            ->assertOk()
            ->assertSee('为您的电脑配置选购配件与整机。')
            ->assertSee('筛选');
        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('shop.public.products.show', $readyBuiltPc))
            ->assertOk()
            ->assertSee('整机电脑');

        $this->get(route('shop.public.products.show', $hiddenPart))->assertNotFound();
        $this->get(route('shop.public.products.show', $outOfStockPart))->assertNotFound();
    }

    public function test_storage_product_uses_the_available_component_stock_photo(): void
    {
        $ssd = InventoryPart::query()->create([
            'name' => '512GB NVMe SSD',
            'sku' => 'STOCK-SSD-IMAGE-01',
            'type' => 'other',
            'description' => 'Solid state drive for a desktop computer.',
            'cost_price' => 80,
            'selling_price' => 120,
            'stock_quantity' => 8,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->get(route('shop.public.products.show', $ssd))
            ->assertOk()
            ->assertSee('512GB NVMe SSD')
            ->assertSee(asset('assets/img/omg/repair-pc-components.jpg'), false)
            ->assertDontSee(asset('assets/img/omg/computer-repair-placeholder.svg'), false);
    }

    public function test_staff_can_upload_multiple_product_photos_for_the_shop_gallery(): void
    {
        Storage::fake('public');
        $staff = $this->staffUser();

        $this->actingAs($staff)->post(route('shop.products.store'), [
            'name' => 'Gallery-ready gaming PC',
            'sku' => 'PC-GALLERY-001',
            'type' => 'ready_built_pc',
            'cost_price' => 1800,
            'selling_price' => 2299,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => '1',
            'images' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('side.png'),
            ],
        ])->assertRedirect(route('shop.products.index'));

        $product = InventoryPart::query()->where('sku', 'PC-GALLERY-001')->firstOrFail();
        $this->assertCount(2, $product->images);
        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image);
        }

        $this->get(route('shop.public.products.show', $product))
            ->assertOk()
            ->assertSee('data-gallery="product-'.$product->id.'"', false)
            ->assertSee('data-bs-slide="next"', false)
            ->assertSee(Storage::disk('public')->url($product->images[0]), false)
            ->assertSee(Storage::disk('public')->url($product->images[1]), false);

        $this->actingAs($staff)->put(route('shop.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'type' => $product->type,
            'cost_price' => $product->cost_price,
            'selling_price' => $product->selling_price,
            'reorder_level' => $product->reorder_level,
            'is_for_sale' => '1',
            'remove_images' => [$product->images[0]],
        ])->assertRedirect(route('shop.products.show', $product));

        $this->assertCount(1, $product->fresh()->images);
        Storage::disk('public')->assertMissing($product->images[0]);
    }

    public function test_ready_built_pc_offers_in_stock_component_upgrades_that_are_added_to_the_cart(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $supplier = Supplier::query()->create(['name' => 'Upgrade options supplier']);
        $pc = InventoryPart::query()->create([
            'name' => 'Upgradeable gaming PC',
            'sku' => 'PC-UPGRADE-001',
            'type' => 'ready_built_pc',
            'supplier_id' => $supplier->id,
            'selling_price' => 2000,
            'cost_price' => 1500,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $ram = InventoryPart::query()->create([
            'name' => '32 GB RAM kit',
            'sku' => 'UPGRADE-RAM-01',
            'type' => 'ram',
            'supplier_id' => $supplier->id,
            'selling_price' => 180,
            'cost_price' => 100,
            'stock_quantity' => 3,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $gpu = InventoryPart::query()->create([
            'name' => 'RTX upgrade graphics card',
            'sku' => 'UPGRADE-GPU-01',
            'type' => 'gpu',
            'supplier_id' => $supplier->id,
            'selling_price' => 650,
            'cost_price' => 500,
            'stock_quantity' => 0,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $pc->upgradeOptions()->attach([$ram->id, $gpu->id]);

        $this->get(route('shop.public.products.show', $pc))
            ->assertOk()
            ->assertSee('Upgrade options')
            ->assertSee('32 GB RAM kit')
            ->assertDontSee('RTX upgrade graphics card');

        $this->actingAs($customer)->postJson(route('shop.cart.add', $pc), [
            'quantity' => 1,
            'upgrade_ids' => ['ram' => $ram->id, 'gpu' => $gpu->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('upgrade_ids');
        $this->assertSame([], session('shop_cart', []));

        $this->actingAs($customer)->postJson(route('shop.cart.add', $pc), [
            'quantity' => 1,
            'upgrade_ids' => ['ram' => $ram->id],
        ])->assertOk()
            ->assertJsonPath('cartCount', 2);
        $this->assertSame([
            $pc->id => 1,
            $ram->id => 1,
        ], session('shop_cart'));
    }

    public function test_public_site_links_to_the_shop_grid_and_legacy_list_redirects_there(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description" content="Computer repair, upgrades, custom PCs, and website design in Malaysia.', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets/img/omg/hero-technician.jpg').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee(route('shop.public'), false);

        $this->get(route('shop.legacy-preview.list'))->assertRedirect(route('shop.public'));
        $this->get(route('shop.legacy-preview.grid'))->assertRedirect(route('shop.public'));
        $this->get(route('shop.legacy-preview.product', ['product' => 'old-product-link']))
            ->assertRedirect(route('shop.public'));
    }

    public function test_product_list_and_grid_pagination_uses_consistent_navigation_for_guests_and_staff(): void
    {
        foreach (range(1, 15) as $index) {
            InventoryPart::query()->create([
                'name' => "Pagination SSD {$index}",
                'sku' => "PAGE-SSD-{$index}",
                'type' => 'storage',
                'description' => 'Product pagination test item.',
                'selling_price' => 100 + $index,
                'cost_price' => 50,
                'stock_quantity' => 5,
                'reorder_level' => 1,
                'is_for_sale' => true,
            ]);
        }

        $filters = ['search' => 'Pagination SSD', 'type' => 'storage', 'sort' => 'name'];
        $this->get(route('shop.public', $filters))
            ->assertOk()
            ->assertSee('aria-label="Product pagination"', false)
            ->assertSeeText('Showing 1 to 12 of 15 results')
            ->assertSee('rel="next"', false)
            ->assertSee('page=2', false)
            ->assertSee('type=storage', false)
            ->assertDontSee('sm:hidden')
            ->assertDontSee('<svg', false);

        $this->get(route('shop.public', [...$filters, 'page' => 2]))
            ->assertOk()
            ->assertSeeText('Showing 13 to 15 of 15 results')
            ->assertSee('rel="prev"', false)
            ->assertSee('Pagination SSD');

        $staff = $this->staffUser();
        $this->actingAs($staff)
            ->get(route('shop.products.grid', $filters))
            ->assertRedirect(route('shop.products.index', [...$filters, 'view' => 'grid']));
        $this->actingAs($staff)
            ->get(route('shop.products.index', [...$filters, 'view' => 'grid']))
            ->assertOk()
            ->assertSee('aria-label="Product pagination"', false)
            ->assertSeeText('Showing 1 to 12 of 15 results')
            ->assertSee('page=2', false)
            ->assertSee('type=storage', false)
            ->assertDontSee('<svg', false);
    }

    public function test_staff_can_list_a_ready_built_pc_for_sale(): void
    {
        $staff = $this->staffUser();
        $supplier = Supplier::query()->create(['name' => 'Complete PC supplier']);
        $ramUpgrade = InventoryPart::query()->create([
            'name' => 'Complete PC 32 GB RAM upgrade',
            'sku' => 'PC-OFFICE-RAM-UPGRADE',
            'type' => 'ram',
            'supplier_id' => $supplier->id,
            'cost_price' => 75,
            'selling_price' => 120,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $gpuUpgrade = InventoryPart::query()->create([
            'name' => 'Complete PC graphics upgrade',
            'sku' => 'PC-OFFICE-GPU-UPGRADE',
            'type' => 'gpu',
            'supplier_id' => $supplier->id,
            'cost_price' => 300,
            'selling_price' => 450,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $unrelatedUpgrade = InventoryPart::query()->create([
            'name' => 'Unrelated RAM option',
            'sku' => 'PC-OTHER-RAM',
            'type' => 'ram',
            'cost_price' => 25,
            'selling_price' => 50,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->actingAs($staff)->get(route('shop.products.create'))
            ->assertOk()
            ->assertSee('For a complete PC sourced from one supplier')
            ->assertSee('Complete PC supplier')
            ->assertSee('Supplier upgrade options');

        $this->actingAs($staff)->getJson(route('shop.products.upgrade-options', [
            'supplier_id' => $supplier->id,
            'q' => 'Complete PC',
        ]))->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonFragment(['id' => $ramUpgrade->id])
            ->assertJsonFragment(['id' => $gpuUpgrade->id])
            ->assertJsonMissing(['id' => $unrelatedUpgrade->id]);

        $this->actingAs($staff)->from(route('shop.products.create'))->post(route('shop.products.store'), [
            'name' => 'Invalid supplier upgrade PC',
            'sku' => 'PC-OFFICE-INVALID',
            'type' => 'ready_built_pc',
            'supplier_id' => $supplier->id,
            'upgrade_option_ids' => [$unrelatedUpgrade->id],
            'cost_price' => 1000,
            'selling_price' => 1300,
            'stock_quantity' => 1,
            'reorder_level' => 0,
        ])->assertRedirect(route('shop.products.create'))
            ->assertSessionHasErrors('upgrade_option_ids');
        $this->assertDatabaseMissing('inventory_parts', ['sku' => 'PC-OFFICE-INVALID']);

        $this->actingAs($staff)->post(route('shop.products.store'), [
            'name' => 'Office PC package',
            'sku' => 'PC-OFFICE-001',
            'type' => 'ready_built_pc',
            'supplier_id' => $supplier->id,
            'upgrade_option_ids' => [$ramUpgrade->id, $gpuUpgrade->id],
            'description' => 'A ready-built desktop for office work.',
            'cost_price' => 1400,
            'selling_price' => 1799,
            'stock_quantity' => 3,
            'reorder_level' => 1,
            'is_for_sale' => '1',
        ])->assertRedirect(route('shop.products.index'));

        $this->assertDatabaseHas('inventory_parts', [
            'sku' => 'PC-OFFICE-001',
            'type' => 'ready_built_pc',
            'supplier_id' => $supplier->id,
            'is_for_sale' => true,
            'stock_quantity' => 3,
        ]);
        $product = InventoryPart::query()->where('sku', 'PC-OFFICE-001')->firstOrFail();
        $this->assertDatabaseHas('inventory_part_supplier', [
            'inventory_part_id' => $product->id,
            'supplier_id' => $supplier->id,
        ]);
        $this->assertDatabaseHas('inventory_part_upgrade_options', [
            'base_inventory_part_id' => $product->id,
            'upgrade_inventory_part_id' => $ramUpgrade->id,
        ]);
        $this->assertDatabaseHas('inventory_part_upgrade_options', [
            'base_inventory_part_id' => $product->id,
            'upgrade_inventory_part_id' => $gpuUpgrade->id,
        ]);
        $this->actingAs($staff)->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('Complete PC supplier');
        $this->actingAs($staff)->get(route('shop.products.edit', $product))
            ->assertOk()
            ->assertSee('Complete PC 32 GB RAM upgrade')
            ->assertSee('Complete PC graphics upgrade');

        $this->get(route('shop.public', ['type' => 'ready_built_pc']))
            ->assertOk()
            ->assertSee('Office PC package')
            ->assertSee('RM 1,799.00')
            ->assertSee('Get a custom PC quote');
        $this->get(route('shop.public.products.show', $product))
            ->assertOk()
            ->assertSee('Complete PC 32 GB RAM upgrade')
            ->assertSee('Complete PC graphics upgrade')
            ->assertDontSee('Unrelated RAM option');

        $this->actingAs($staff)->post(route('billing.store'), [
            'type' => 'quotation',
            'customer_name' => 'PC resale customer',
            'customer_email' => 'pc-resale@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'inventory_part_id' => $product->id,
                'quantity' => 1,
                'unit_cost' => 1400,
                'unit_price' => 1799,
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('billing_documents', [
            'customer_email' => 'pc-resale@example.test',
            'total' => 1799,
        ]);
        $this->assertDatabaseHas('billing_document_items', [
            'inventory_part_id' => $product->id,
            'unit_cost' => 1400,
            'unit_price' => 1799,
        ]);
    }

    public function test_inventory_parts_stay_out_of_builder_and_catalog_parts_can_be_quoted(): void
    {
        config(['billing.tax_rate' => 6]);
        $staff = $this->staffUser();
        $cpu = InventoryPart::query()->create([
            'name' => 'Builder test CPU',
            'sku' => 'BUILDER-CPU-01',
            'type' => 'cpu',
            'selling_price' => 250,
            'cost_price' => 180,
            'stock_quantity' => 2,
            'reorder_level' => 1,
        ]);
        $outOfStockGpu = InventoryPart::query()->create([
            'name' => 'Unavailable builder GPU',
            'sku' => 'BUILDER-GPU-01',
            'type' => 'gpu',
            'selling_price' => 600,
            'cost_price' => 450,
            'stock_quantity' => 0,
            'reorder_level' => 1,
        ]);
        $builderCpu = CustomPcComponent::query()->create([
            'name' => 'Builder catalogue CPU',
            'sku' => 'BUILDER-CATALOG-CPU-01',
            'type' => 'cpu',
            'selling_price' => 250,
            'cost_price' => 180,
        ]);

        $builder = $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('Custom PC & laptop builder')
            ->assertSee('6.00%')
            ->assertSee('Build details')
            ->assertSee('Customer details')
            ->assertSee('Quotation details')
            ->assertDontSee('Build and customer details')
            ->assertSee('name="custom_pc_build" value="1"', false)
            ->assertSee('Select a motherboard to filter processors by socket')
            ->assertSee('Starter profiles suggest targets only')
            ->assertSee('Starter profile')
            ->assertSee('Basic / low-end')
            ->assertSee('Mid-range')
            ->assertSee('High-end')
            ->assertSee('Choose a profile to see suggested specs')
            ->assertSee('This guide will not add parts or prices')
            ->assertSee('select exact catalogue items with Browse parts')
            ->assertSee('build-template-guidance', false)
            ->assertSee('component-profile-guidance', false)
            ->assertSee('Matches profile spec')
            ->assertSee('Approximate performance')
            ->assertSee('data-performance-gaming', false)
            ->assertSee('data-performance-work', false)
            ->assertSee('not a benchmark or guaranteed FPS')
            ->assertSee('Section')
            ->assertSee('CPU')
            ->assertSee('GPU')
            ->assertSee('RAM')
            ->assertSee('Motherboard')
            ->assertSee('Storage')
            ->assertSee('Power supply')
            ->assertSee('Case')
            ->assertSee('Cooling')
            ->assertSee('Operating system')
            ->assertSee('Software / Microsoft')
            ->assertSee('Add another device')
            ->assertSee('Laptop')
            ->assertSee('Peripheral')
            ->assertSee('laptop-brand', false)
            ->assertSee('laptop-model', false)
            ->assertSee('laptop-specifications', false)
            ->assertSee('Add component')
            ->assertSee('id="whatsapp-build-message"', false)
            ->assertSee('id="copy-whatsapp-message"', false)
            ->assertSee('Copy WhatsApp message')
            ->assertDontSee('List in shop')
            ->assertSee('title="Remove component"', false)
            ->assertSee('viewBox="0 0 16 16"', false)
            ->assertSee('Search parts')
            ->assertSee('id="new-marketplace" name="marketplace"', false)
            ->assertSee('value="shopee">Shopee', false)
            ->assertSee('value="lazada">Lazada', false)
            ->assertSee('value="tiktok_shop">TikTok Shop', false)
            ->assertSee('Category (optional)')
            ->assertSee('name="url"', false)
            ->assertSee('Add marketplace link')
            ->assertSee('Min selling price (RM)')
            ->assertSee('Max selling price (RM)')
            ->assertSee('Common specifications')
            ->assertSee('Rated speed')
            ->assertSee('VRAM')
            ->assertSee('Manage builder parts')
            ->assertDontSee('id="builder-part-form"', false)
            ->assertDontSee('USD')
            ->assertSee('Supplier source')
            ->assertDontSee($cpu->name)
            ->assertDontSee($outOfStockGpu->name)
            ->assertDontSee('type="submit" disabled', false)
            ->assertSee(route('billing.store'), false);
        $pageContent = $builder->getContent();
        $this->assertLessThan(
            strpos($pageContent, 'const pickerModal'),
            strpos($pageContent, 'vendors/bootstrap/bootstrap.min.js'),
            'Bootstrap must load before the component picker script initializes.',
        );
        preg_match('/<tbody class="component-lines">(.*?)<\/tbody>/s', $pageContent, $componentLines);
        $this->assertSame(12, preg_match_all('/<tr class="component-line"/', $componentLines[1] ?? ''));
        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', ['category' => 'gpu']))
            ->assertOk()
            ->assertJsonMissing(['name' => $outOfStockGpu->name]);

        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Custom build customer',
            'customer_email' => 'custom-build@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 6,
            'notes' => 'Custom PC build',
            'items' => [[
                'custom_pc_component_id' => $builderCpu->id,
                'quantity' => 1,
                'unit_cost' => 180,
                'unit_price' => 250,
            ]],
        ])->assertSessionHasNoErrors();

        $quote = BillingDocument::query()->where('customer_email', 'custom-build@example.test')->firstOrFail();
        $this->assertSame('quotation', $quote->type);
        $this->assertSame('draft', $quote->status);
        $this->assertSame(6.0, (float) $quote->tax_rate);
        $this->assertSame(265.0, (float) $quote->total);
        $this->assertSame($builderCpu->id, $quote->items()->firstOrFail()->custom_pc_component_id);
        $this->assertNull($quote->items()->firstOrFail()->inventory_part_id);
        $this->assertSame(180.0, (float) $quote->items()->firstOrFail()->unit_cost);
        $this->assertSame(2, $cpu->fresh()->stock_quantity);
    }

    public function test_custom_pc_build_can_be_listed_as_a_ready_built_shop_product(): void
    {
        $staff = $this->staffUser();
        $cpu = CustomPcComponent::query()->create([
            'name' => 'Shop-list CPU',
            'type' => 'cpu',
            'cost_price' => 500,
            'selling_price' => 800,
        ]);
        $gpu = CustomPcComponent::query()->create([
            'name' => 'Shop-list GPU',
            'type' => 'gpu',
            'cost_price' => 700,
            'selling_price' => 1000,
        ]);

        $draftData = [
            'build_name' => 'Creator workstation',
            'intended_use' => 'Video editing',
            'customer_name' => 'Private customer name',
            'tax_rate' => 6,
            'discount_amount' => 100,
            'items' => [
                [
                    'custom_pc_component_id' => $cpu->id,
                    'quantity' => 1,
                    'unit_cost' => 500,
                    'unit_price' => 800,
                    'build_group' => '1',
                ],
                [
                    'custom_pc_component_id' => $gpu->id,
                    'quantity' => 1,
                    'unit_cost' => 700,
                    'unit_price' => 1000,
                    'build_group' => '1',
                ],
            ],
        ];
        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.store'), $draftData)
            ->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHasNoErrors();

        $draft = CustomPcBuildDraft::query()->where('build_name', 'Creator workstation')->firstOrFail();
        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.index'))
            ->assertOk()
            ->assertSee('List in shop');
        $response = $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.list-in-shop', $draft), [
            'build_name' => 'Unsaved name must not be used',
        ])->assertSessionHasNoErrors();

        $product = InventoryPart::query()->where('name', 'Creator workstation')->firstOrFail();
        $response->assertRedirect(route('shop.products.show', $product));
        $this->assertSame($product->id, $draft->fresh()->listed_inventory_part_id);
        $this->assertSame('ready_built_pc', $product->type);
        $this->assertTrue($product->is_for_sale);
        $this->assertSame(1, $product->stock_quantity);
        $this->assertSame(1200.0, (float) $product->cost_price);
        $this->assertSame(1802.0, (float) $product->selling_price);
        $this->assertStringContainsString('CPU: Shop-list CPU', $product->description);
        $this->assertStringContainsString('GPU: Shop-list GPU', $product->description);
        $this->assertStringNotContainsString('Private customer name', $product->description);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $product->id,
            'user_id' => $staff->id,
            'type' => 'received',
            'quantity_change' => 1,
            'quantity_after' => 1,
        ]);
        $this->get(route('shop.public.products.show', $product))
            ->assertOk()
            ->assertSee('Creator workstation')
            ->assertSee('Shop-list CPU');
        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.index'))
            ->assertOk()
            ->assertSee('Listed in shop')
            ->assertSee('View listing');
        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.list-in-shop', $draft))
            ->assertStatus(409);
        $this->assertSame(1, InventoryPart::query()->where('name', 'Creator workstation')->count());
    }

    public function test_custom_pc_shop_listing_requires_component_prices(): void
    {
        $staff = $this->staffUser();
        $cpu = CustomPcComponent::query()->create([
            'name' => 'Unpriced shop-list CPU',
            'type' => 'cpu',
        ]);

        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.store'), [
            'build_name' => 'Unpriced PC',
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'quantity' => 1,
                'unit_cost' => 0,
                'unit_price' => '',
            ]],
        ])->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHasNoErrors();
        $draft = CustomPcBuildDraft::query()->where('build_name', 'Unpriced PC')->firstOrFail();

        $this->actingAs($staff)->from(route('shop.custom-pc-builder.drafts.index'))
            ->post(route('shop.custom-pc-builder.drafts.list-in-shop', $draft))
            ->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHasErrors('items.0.unit_price');

        $this->assertDatabaseMissing('inventory_parts', ['name' => 'Unpriced PC']);
    }

    public function test_custom_pc_builder_seeds_socket_specs_and_filters_cpu_options(): void
    {
        $this->seed(PcPartsSeeder::class);
        $staff = $this->staffUser();

        $am5Cpu = CustomPcComponent::query()->where('sku', 'DEMO-CPU-001')->firstOrFail();
        $intelCpu = CustomPcComponent::query()->where('sku', 'DEMO-CPU-002')->firstOrFail();
        $am5Board = CustomPcComponent::query()->where('sku', 'DEMO-MB-001')->firstOrFail();
        $intelBoard = CustomPcComponent::query()->where('sku', 'DEMO-MB-002')->firstOrFail();

        $this->assertSame('AM5', $am5Cpu->specification('Socket'));
        $this->assertSame('LGA1700', $intelCpu->specification('Socket'));
        $this->assertSame('AM5', $am5Board->specification('Socket'));
        $this->assertSame('LGA1700', $intelBoard->specification('Socket'));
        $this->assertSame('AMD B650', $am5Board->specification('Chipset'));
        $this->assertSame('6', $am5Cpu->specification('Cores'));
        $this->assertSame('operating_system', CustomPcComponent::query()->where('sku', 'DEMO-OS-W11H-001')->firstOrFail()->type);
        $this->assertSame('software', CustomPcComponent::query()->where('sku', 'DEMO-SW-M365-001')->firstOrFail()->type);
        $usbExtension = CustomPcComponent::query()->where('sku', 'DEMO-USB-EXT-001')->firstOrFail();
        $this->assertSame('peripheral', $usbExtension->type);
        $this->assertSame('USB-A male to USB-A female', $usbExtension->specification('Connector'));

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('Search parts')
            ->assertDontSee($am5Cpu->name);
        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'search' => 'AMD Ryzen 5 7600',
        ]))
            ->assertOk()
            ->assertJsonFragment(['name' => $am5Cpu->name, 'socket' => 'AM5'])
            ->assertJsonFragment(['Cores' => '6'])
            ->assertJsonMissing(['name' => $intelCpu->name, 'socket' => 'LGA1700']);
        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'peripheral',
            'search' => 'extension cable',
        ]))->assertOk()->assertJsonFragment(['name' => $usbExtension->name]);
    }

    public function test_custom_pc_quote_can_include_multiple_compatible_pc_builds(): void
    {
        $this->seed(PcPartsSeeder::class);
        $staff = $this->staffUser();
        $parts = CustomPcComponent::query()
            ->whereIn('sku', ['DEMO-CPU-001', 'DEMO-MB-001', 'DEMO-CPU-002', 'DEMO-MB-002'])
            ->get()
            ->keyBy('sku');

        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Multiple PC build customer',
            'customer_email' => 'multiple-pc-build@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [
                ['custom_pc_component_id' => $parts['DEMO-CPU-001']->id, 'quantity' => 1, 'unit_cost' => 650, 'unit_price' => 799, 'build_group' => '1'],
                ['custom_pc_component_id' => $parts['DEMO-MB-001']->id, 'quantity' => 1, 'unit_cost' => 580, 'unit_price' => 699, 'build_group' => '1'],
                ['custom_pc_component_id' => $parts['DEMO-CPU-002']->id, 'quantity' => 1, 'unit_cost' => 520, 'unit_price' => 649, 'build_group' => '2'],
                ['custom_pc_component_id' => $parts['DEMO-MB-002']->id, 'quantity' => 1, 'unit_cost' => 540, 'unit_price' => 679, 'build_group' => '2'],
            ],
        ])->assertSessionHasNoErrors();

        $quote = BillingDocument::query()->where('customer_email', 'multiple-pc-build@example.test')->firstOrFail();
        $this->assertSame(2826.0, (float) $quote->total);
        $this->assertSame(4, $quote->items()->count());
        $this->assertSame(650.0, (float) $quote->items()->where('custom_pc_component_id', $parts['DEMO-CPU-001']->id)->firstOrFail()->unit_cost);
    }

    public function test_staff_can_save_edit_list_and_delete_incomplete_custom_pc_build_drafts(): void
    {
        $staff = $this->staffUser();
        $cpu = CustomPcComponent::query()->create([
            'name' => 'Draft list test CPU',
            'sku' => 'DRAFT-LIST-CPU-01',
            'type' => 'cpu',
            'cost_price' => 180,
            'selling_price' => 250,
        ]);

        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.store'), [
            'build_name' => 'Editing workstation',
            'intended_use' => 'Video editing and design',
            'items' => [],
        ])->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHas('success', 'Custom PC build draft saved.');

        $draft = CustomPcBuildDraft::query()->firstOrFail();
        $this->assertSame([], $draft->form_data['items']);

        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.index'))
            ->assertOk()
            ->assertSee('Saved PC build drafts')
            ->assertSee('Editing workstation')
            ->assertSee('Video editing and design')
            ->assertSee('No customer assigned')
            ->assertSee('No parts selected yet');

        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.edit', $draft))
            ->assertOk()
            ->assertSee('value="Editing workstation"', false)
            ->assertSee('value="Video editing and design"', false)
            ->assertSee('Update saved build draft');

        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.update', $draft), [
            'build_name' => 'Editing workstation',
            'intended_use' => 'Video editing and design',
            'customer_name' => 'Avery Customer',
            'customer_email' => 'avery@example.test',
            'tax_rate' => 6,
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'component_type' => 'cpu',
                'build_group' => '1',
                'quantity' => 1,
                'unit_cost' => 180,
                'unit_price' => 250,
            ]],
        ])->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHas('success', 'Custom PC build draft updated.');

        $draft->refresh();
        $this->assertSame('Avery Customer', $draft->customer_name);
        $this->assertSame($cpu->id, $draft->form_data['items'][0]['custom_pc_component_id']);
        $this->actingAs($staff)->get(route('shop.custom-pc-builder.drafts.index'))
            ->assertOk()
            ->assertSee('Avery Customer')
            ->assertSee('avery@example.test')
            ->assertSee('Draft list test CPU');

        $this->actingAs($staff)->delete(route('shop.custom-pc-builder.drafts.destroy', $draft))
            ->assertRedirect(route('shop.custom-pc-builder.drafts.index'));
        $this->assertDatabaseMissing('custom_pc_build_drafts', ['id' => $draft->id]);
    }

    public function test_custom_pc_build_draft_accepts_selected_components_without_prices(): void
    {
        $staff = $this->staffUser();
        $cpu = CustomPcComponent::query()->create([
            'name' => 'Unpriced draft CPU',
            'type' => 'cpu',
        ]);

        $this->actingAs($staff)->post(route('shop.custom-pc-builder.drafts.store'), [
            'build_name' => 'Unpriced PC plan',
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'component_type' => 'cpu',
                'build_group' => '1',
                'quantity' => 1,
                'unit_cost' => '',
                'unit_price' => '',
            ]],
        ])->assertRedirect(route('shop.custom-pc-builder.drafts.index'))
            ->assertSessionHas('success', 'Custom PC build draft saved.');

        $draft = CustomPcBuildDraft::query()->firstOrFail();
        $this->assertSame($cpu->id, $draft->form_data['items'][0]['custom_pc_component_id']);
        $this->assertNull($draft->form_data['items'][0]['unit_cost']);
        $this->assertNull($draft->form_data['items'][0]['unit_price']);

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('data-save-build-draft', false)
            ->assertSee('Enter an RM quote price for this catalog item.');
    }

    public function test_custom_pc_builder_catalog_search_filters_by_price_and_supplier(): void
    {
        $staff = $this->staffUser();
        $supplier = Supplier::query()->create(['name' => 'Catalog source supplier']);
        $catalogCpu = CustomPcComponent::query()->create([
            'name' => 'Zero stock catalog CPU',
            'sku' => 'CSV-CPU-TEST-1',
            'type' => 'cpu',
            'catalog_price' => 9999,
            'catalog_currency' => 'USD',
            'selling_price' => 451.50,
        ]);
        CustomPcComponent::query()->create([
            'name' => 'Unlinked catalog CPU',
            'sku' => 'CSV-CPU-TEST-2',
            'type' => 'cpu',
            'catalog_price' => 20,
            'catalog_currency' => 'USD',
            'selling_price' => 20,
        ]);
        $catalogCpu->suppliers()->attach($supplier->id);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'price_min' => 400,
            'price_max' => 500,
            'supplier' => 'assigned',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment([
                'id' => $catalogCpu->id,
                'name' => $catalogCpu->name,
                'stock_quantity' => null,
                'catalog_price' => 9999.0,
                'catalog_currency' => 'USD',
                'cost_price' => 0.0,
                'supplier' => $supplier->name,
            ]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'supplier' => 'unassigned',
        ]))->assertOk()->assertJsonFragment(['name' => 'Unlinked catalog CPU']);
    }

    public function test_custom_pc_builder_search_filters_ram_speed_capacity_and_gpu_memory(): void
    {
        $staff = $this->staffUser();
        $fastRam = CustomPcComponent::query()->create([
            'name' => '6000 MT/s RAM kit',
            'type' => 'ram',
            'description' => "Capacity: 32 GB\nRated speed: 6000 MT/s",
        ]);
        CustomPcComponent::query()->create([
            'name' => 'Slower RAM kit',
            'type' => 'ram',
            'description' => "Capacity: 16 GB\nRated speed: 3200 MT/s",
        ]);
        $highMemoryGpu = CustomPcComponent::query()->create([
            'name' => '12 GB graphics card',
            'type' => 'gpu',
            'description' => 'Memory: 12 GB GDDR6',
        ]);
        CustomPcComponent::query()->create([
            'name' => '8 GB graphics card',
            'type' => 'gpu',
            'description' => 'Memory: 8 GB GDDR6',
        ]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'ram',
            'ram_speed' => '6000',
            'ram_capacity' => '32 GB',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $fastRam->name]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'gpu',
            'gpu_memory' => '12 GB',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $highMemoryGpu->name]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'gpu_memory' => '12 GB',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('catalog-ram-speed', false)
            ->assertSee('catalog-ram-capacity', false)
            ->assertSee('catalog-gpu-memory', false);
    }

    public function test_custom_pc_builder_filters_specifications_for_cpu_storage_and_other_parts(): void
    {
        $staff = $this->staffUser();
        $am5Cpu = CustomPcComponent::query()->create([
            'name' => '8-core AM5 processor',
            'type' => 'cpu',
            'description' => "Socket: AM5\nCores: 8",
        ]);
        CustomPcComponent::query()->create([
            'name' => '6-core LGA1700 processor',
            'type' => 'cpu',
            'description' => "Socket: LGA1700\nCores: 6",
        ]);
        $nvmeDrive = CustomPcComponent::query()->create([
            'name' => '1 TB NVMe drive',
            'type' => 'storage',
            'description' => "Capacity: 1 TB\nInterface: PCIe 4.0 x4 NVMe",
        ]);
        CustomPcComponent::query()->create([
            'name' => '512 GB SATA drive',
            'type' => 'storage',
            'description' => "Capacity: 512 GB\nInterface: SATA",
        ]);
        $atxPowerSupply = CustomPcComponent::query()->create([
            'name' => '750 W ATX power supply',
            'type' => 'power_supply',
            'description' => "Continuous output: 750 W\nForm factor: ATX",
        ]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'cpu_socket' => 'AM5',
            'cpu_cores' => '8',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $am5Cpu->name]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'storage',
            'storage_capacity' => '1 TB',
            'storage_interface' => 'NVMe',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $nvmeDrive->name]);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'power_supply',
            'power_wattage' => '750 W',
            'power_form_factor' => 'ATX',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $atxPowerSupply->name]);

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('catalog-storage-capacity', false)
            ->assertSee('catalog-storage-interface', false)
            ->assertSee('catalog-motherboard-memory', false)
            ->assertSee('catalog-peripheral-connector', false)
            ->assertSee('catalog-case-form-factor', false);
    }

    public function test_custom_pc_builder_shows_selected_component_name_prominently(): void
    {
        $staff = $this->staffUser();
        $gpu = CustomPcComponent::query()->create([
            'name' => 'MSI RTX 5060 Ti 8G INSPIRE 2X',
            'type' => 'gpu',
            'description' => "Name: MSI RTX 5060 Ti 8G INSPIRE 2X\nMemory: 8 GB GDDR6\nSource: video-card.csv",
        ]);

        $this->actingAs($staff)
            ->withSession(['_old_input' => [
                'items' => [[
                    'custom_pc_component_id' => $gpu->id,
                    'component_type' => 'gpu',
                    'build_group' => '1',
                    'quantity' => 1,
                    'unit_cost' => 1000,
                    'unit_price' => 1200,
                ]],
            ]])
            ->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('component-selected-name', false)
            ->assertSee('MSI RTX 5060 Ti 8G INSPIRE 2X')
            ->assertSee('Builder catalogue · No customer price set · No supplier linked');
    }

    public function test_staff_can_add_supplier_from_custom_pc_builder_and_link_component(): void
    {
        $staff = $this->staffUser();
        $existingSupplier = Supplier::query()->create(['name' => 'Existing builder supplier']);
        $part = CustomPcComponent::query()->create([
            'name' => 'Unlinked builder component',
            'sku' => 'BUILDER-SUPPLIER-1',
            'type' => 'cpu',
        ]);
        $part->suppliers()->attach($existingSupplier->id);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'supplier_type' => 'shopee',
            'name' => 'Builder Shopee supplier',
            'contact_name' => 'Alex Tan',
            'email' => 'alex@example.test',
            'phone' => '+60123456789',
            'website' => 'https://supplier.example.test',
            'shopee_product_url' => 'https://shopee.com.my/Item-i.123.456',
            'shopee_shop_url' => 'https://shopee.com.my/shop/123456',
            'notes' => 'Ships from Kuala Lumpur.',
            'cost_price' => 120.50,
            'unit_price' => 159.90,
        ])->assertCreated()
            ->assertJsonPath('supplier.name', 'Builder Shopee supplier')
            ->assertJsonPath('supplier.shopee_shop_url', 'https://shopee.com.my/shop/123456')
            ->assertJsonPath('supplier.cost_price', 120.5)
            ->assertJsonPath('supplier.unit_price', 159.9)
            ->assertJsonPath('part_id', $part->id)
            ->assertJsonCount(2, 'supplier_ids');

        $supplier = Supplier::query()->where('shopee_shop_url', 'https://shopee.com.my/shop/123456')->firstOrFail();
        $this->assertSame('Alex Tan', $supplier->contact_name);
        $this->assertSame('alex@example.test', $supplier->email);
        $this->assertSame('+60123456789', $supplier->phone);
        $this->assertSame('https://supplier.example.test', $supplier->website);
        $this->assertSame('Ships from Kuala Lumpur.', $supplier->notes);
        $this->assertTrue($part->fresh()->suppliers->contains('id', $existingSupplier->id));
        $this->assertSame(
            'https://shopee.com.my/Item-i.123.456',
            DB::table('custom_pc_component_supplier')
                ->where('custom_pc_component_id', $part->id)
                ->where('supplier_id', $supplier->id)
                ->value('shopee_product_url'),
        );
        $this->assertSame(120.5, (float) DB::table('custom_pc_component_supplier')
            ->where('custom_pc_component_id', $part->id)
            ->where('supplier_id', $supplier->id)
            ->value('cost_price'));
        $this->assertSame(159.9, (float) DB::table('custom_pc_component_supplier')
            ->where('custom_pc_component_id', $part->id)
            ->where('supplier_id', $supplier->id)
            ->value('unit_price'));
        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', [
            'category' => 'cpu',
            'supplier' => $supplier->id,
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => $part->name])
            ->assertJsonFragment(['supplier_ids' => [$existingSupplier->id, $supplier->id]])
            ->assertJsonFragment([
                'name' => $supplier->name,
                'cost_price' => 120.5,
                'unit_price' => 159.9,
            ]);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'supplier_type' => 'shopee',
            'name' => 'Another builder supplier',
            'shopee_product_url' => 'https://shopee.com.my/Another-item-i.987.654',
            'shopee_shop_url' => 'https://shopee.com.my/shop/987654',
            'cost_price' => 200,
            'unit_price' => 250,
        ])->assertCreated()->assertJsonCount(3, 'supplier_ids');

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'supplier_type' => 'shopee',
            'name' => 'Builder Shopee supplier',
            'shopee_product_url' => 'https://shopee.com.my/Another-item-i.123.789',
            'shopee_shop_url' => 'https://shopee.com.my/shop/123456/',
            'cost_price' => 125,
            'unit_price' => 165,
        ])->assertCreated()
            ->assertJsonPath('supplier.id', $supplier->id)
            ->assertJsonCount(3, 'supplier_ids');

        $this->assertSame(3, $part->fresh()->suppliers()->count());
        $this->assertDatabaseCount('suppliers', 3);
    }

    public function test_custom_pc_builder_can_link_a_non_shopee_supplier(): void
    {
        $staff = $this->staffUser();
        $part = CustomPcComponent::query()->create([
            'name' => 'Local supplier component',
            'type' => 'cpu',
        ]);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'supplier_type' => 'other',
            'name' => 'Local parts supplier',
            'website' => 'https://local-supplier.example.test',
            'cost_price' => 80,
            'unit_price' => 100,
        ])->assertCreated()
            ->assertJsonPath('supplier.type', 'other')
            ->assertJsonPath('supplier.shopee_shop_url', null)
            ->assertJsonPath('supplier.cost_price', 80)
            ->assertJsonPath('supplier.unit_price', 100);

        $supplier = Supplier::query()->firstOrFail();
        $this->assertNull($supplier->shopee_shop_url);
        $this->assertSame(1, $part->fresh()->suppliers()->count());
        $this->assertNull(DB::table('custom_pc_component_supplier')
            ->where('custom_pc_component_id', $part->id)
            ->where('supplier_id', $supplier->id)
            ->value('shopee_product_url'));
    }

    public function test_custom_pc_builder_can_add_marketplace_links_with_optional_category(): void
    {
        $staff = $this->staffUser();
        $part = CustomPcComponent::query()->create([
            'name' => 'Marketplace link component',
            'type' => 'gpu',
        ]);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.marketplace-link', $part), [
            'marketplace' => 'lazada',
            'url' => 'https://www.lazada.com.my/products/example.html',
            'category' => 'gpu',
        ])->assertCreated()
            ->assertJsonPath('link.marketplace', 'lazada')
            ->assertJsonPath('link.url', 'https://www.lazada.com.my/products/example.html')
            ->assertJsonPath('link.category', 'gpu');

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.marketplace-link', $part), [
            'marketplace' => 'shopee',
            'url' => 'https://shopee.com.my/product/123',
        ])->assertCreated()
            ->assertJsonPath('link.marketplace', 'shopee')
            ->assertJsonPath('link.category', null);

        $this->assertDatabaseCount('custom_pc_component_marketplace_links', 2);
        $this->assertDatabaseCount('suppliers', 0);

        $this->actingAs($staff)->getJson(route('shop.custom-pc-builder.components', ['category' => 'gpu']))
            ->assertOk()
            ->assertJsonPath('data.0.marketplace_links.0.marketplace', 'lazada')
            ->assertJsonPath('data.0.marketplace_links.0.category', 'gpu')
            ->assertJsonPath('data.0.marketplace_links.1.marketplace', 'shopee')
            ->assertJsonPath('data.0.marketplace_links.1.category', null);
    }

    public function test_adding_supplier_from_builder_validates_supplier_details(): void
    {
        $staff = $this->staffUser();
        $part = CustomPcComponent::query()->create([
            'name' => 'Supplier validation component',
            'type' => 'cpu',
        ]);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'name' => 'Invalid product supplier',
            'shopee_product_url' => 'https://example.com/product',
            'shopee_shop_url' => 'https://shopee.com.my/shop/123456',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['shopee_product_url']);

        $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.supplier', $part), [
            'shopee_product_url' => 'https://shopee.com.my/product/123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['shopee_shop_url']);

        $this->assertCount(0, $part->fresh()->suppliers);
        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_builder_component_creation_does_not_create_inventory_stock(): void
    {
        $staff = $this->staffUser();

        $response = $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.store'), [
            'name' => 'New builder-only GPU',
            'sku' => 'BUILDER-ONLY-GPU-1',
            'type' => 'gpu',
            'description' => 'Memory: 16 GB',
            'cost_price' => 1200,
            'selling_price' => 1500,
        ])->assertCreated()
            ->assertJsonPath('name', 'New builder-only GPU')
            ->assertJsonPath('stock_quantity', null)
            ->assertJsonPath('specifications.Memory', '16 GB');

        $this->assertDatabaseHas('custom_pc_components', [
            'id' => $response->json('id'),
            'sku' => 'BUILDER-ONLY-GPU-1',
            'name' => 'New builder-only GPU',
            'type' => 'gpu',
        ]);
        $this->assertDatabaseMissing('inventory_parts', ['sku' => 'BUILDER-ONLY-GPU-1']);
    }

    public function test_builder_component_can_be_saved_without_cost_or_customer_price(): void
    {
        $staff = $this->staffUser();

        $response = $this->actingAs($staff)->postJson(route('shop.custom-pc-builder.components.store'), [
            'name' => 'Unpriced builder CPU',
            'sku' => 'BUILDER-UNPRICED-CPU-1',
            'type' => 'cpu',
            'description' => 'Brand: AMD',
        ])->assertCreated()
            ->assertJsonPath('name', 'Unpriced builder CPU')
            ->assertJsonPath('cost_price', 0)
            ->assertJsonPath('selling_price', 0);

        $this->assertDatabaseHas('custom_pc_components', [
            'id' => $response->json('id'),
            'name' => 'Unpriced builder CPU',
            'cost_price' => 0,
            'selling_price' => 0,
        ]);
        $this->assertDatabaseMissing('inventory_parts', ['sku' => 'BUILDER-UNPRICED-CPU-1']);
    }

    public function test_builder_catalog_parts_can_be_edited_and_deleted_without_removing_quoted_parts(): void
    {
        $staff = $this->staffUser();
        $part = CustomPcComponent::query()->create([
            'name' => 'Editable builder part',
            'sku' => 'BUILDER-EDIT-1',
            'type' => 'gpu',
            'description' => 'Memory: 8 GB',
            'cost_price' => 100,
            'selling_price' => 150,
        ]);

        $this->actingAs($staff)->putJson(route('shop.custom-pc-builder.components.update', $part), [
            'name' => 'Updated builder part',
            'sku' => 'BUILDER-EDIT-1',
            'type' => 'gpu',
            'description' => 'Memory: 12 GB',
            'cost_price' => 200,
            'selling_price' => 275,
        ])->assertOk()
            ->assertJsonPath('part.name', 'Updated builder part')
            ->assertJsonPath('part.selling_price', 275);

        $this->assertDatabaseHas('custom_pc_components', [
            'id' => $part->id,
            'name' => 'Updated builder part',
            'description' => 'Memory: 12 GB',
            'cost_price' => 200,
            'selling_price' => 275,
        ]);
        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Builder catalogue history customer',
            'customer_email' => 'builder-catalog-history@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'custom_pc_component_id' => $part->id,
                'quantity' => 1,
                'unit_cost' => 200,
                'unit_price' => 275,
            ]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($staff)->deleteJson(route('shop.custom-pc-builder.components.destroy', $part))
            ->assertUnprocessable()
            ->assertJsonFragment(['message' => 'This part is used by a quotation or invoice and cannot be deleted.']);

        $unusedPart = CustomPcComponent::query()->create([
            'name' => 'Unused builder part',
            'type' => 'gpu',
        ]);
        $this->actingAs($staff)->deleteJson(route('shop.custom-pc-builder.components.destroy', $unusedPart))
            ->assertOk();
        $this->assertDatabaseMissing('custom_pc_components', ['id' => $unusedPart->id]);
    }

    public function test_builder_parts_crud_has_its_own_page_linked_from_the_builder(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee(route('shop.custom-pc-builder.parts'), false)
            ->assertSee('Manage builder parts');

        $this->actingAs($staff)->get(route('shop.custom-pc-builder.parts'))
            ->assertOk()
            ->assertSee('Manage builder parts')
            ->assertSee('Add builder part')
            ->assertSee('Search name or SKU')
            ->assertSee('Part name')
            ->assertSee(route('shop.custom-pc-builder'), false);
    }

    public function test_custom_laptop_quote_saves_device_details_and_peripherals(): void
    {
        $staff = $this->staffUser();
        $laptop = CustomPcComponent::query()->create([
            'name' => 'ThinkPad E14 Gen 6',
            'sku' => 'QUOTE-LAPTOP-E14-6',
            'type' => 'laptop',
            'description' => 'Brand: Lenovo'."\n".'Model: ThinkPad E14 Gen 6',
        ]);
        $peripheral = CustomPcComponent::query()->create([
            'name' => 'USB-C docking station',
            'sku' => 'QUOTE-LAPTOP-DOCK-1',
            'type' => 'peripheral',
        ]);

        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Laptop quote customer',
            'customer_email' => 'laptop-quote@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'notes' => 'Laptop bundle',
            'device_types' => ['laptop'],
            'device_details' => [[
                'brand' => 'Lenovo',
                'model' => 'ThinkPad E14 Gen 6',
                'specifications' => '16 GB RAM, 512 GB SSD',
            ]],
            'items' => [
                [
                    'custom_pc_component_id' => $laptop->id,
                    'quantity' => 1,
                    'unit_cost' => 1800,
                    'unit_price' => 2400,
                    'component_type' => 'laptop',
                    'build_group' => '1',
                ],
                [
                    'custom_pc_component_id' => $peripheral->id,
                    'quantity' => 1,
                    'unit_cost' => 200,
                    'unit_price' => 300,
                    'component_type' => 'peripheral',
                    'build_group' => '1',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $quote = BillingDocument::query()->where('customer_email', 'laptop-quote@example.test')->firstOrFail();
        $this->assertStringContainsString('Brand: Lenovo', $quote->notes);
        $this->assertStringContainsString('Model: ThinkPad E14 Gen 6', $quote->notes);
        $this->assertStringContainsString('Specifications: 16 GB RAM, 512 GB SSD', $quote->notes);
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'custom_pc_component_id' => $laptop->id,
        ]);
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'custom_pc_component_id' => $peripheral->id,
        ]);
    }

    public function test_custom_pc_quote_can_use_zero_stock_catalog_part_with_manual_rm_price(): void
    {
        $staff = $this->staffUser();
        $cpu = CustomPcComponent::query()->create([
            'name' => 'Catalog quote CPU',
            'sku' => 'CSV-CPU-QUOTE-1',
            'type' => 'cpu',
            'description' => 'Socket: AM5',
            'catalog_price' => 451.50,
            'catalog_currency' => 'USD',
        ]);

        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Catalog part quote customer',
            'customer_email' => 'catalog-part-quote@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'quantity' => 1,
                'unit_cost' => 500,
                'unit_price' => 900,
            ]],
        ])->assertSessionHasNoErrors();

        $quote = BillingDocument::query()->where('customer_email', 'catalog-part-quote@example.test')->firstOrFail();
        $this->assertSame(900.0, (float) $quote->total);
        $this->assertSame(500.0, (float) $quote->items()->firstOrFail()->unit_cost);
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'custom_pc_component_id' => $cpu->id,
            'inventory_part_id' => null,
        ]);
        $this->assertDatabaseMissing('inventory_parts', ['sku' => $cpu->sku]);

        $this->from(route('shop.custom-pc-builder'))->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Missing unit cost customer',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'quantity' => 1,
                'unit_price' => 900,
            ]],
        ])->assertRedirect(route('shop.custom-pc-builder'))
            ->assertSessionHasErrors('items.0.unit_cost');

        $this->from(route('shop.custom-pc-builder'))->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Missing manual price customer',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'custom_pc_component_id' => $cpu->id,
                'quantity' => 1,
                'unit_price' => '',
            ]],
        ])->assertRedirect(route('shop.custom-pc-builder'))
            ->assertSessionHasErrors('items.0.unit_price');
    }

    public function test_custom_pc_quote_can_include_operating_system_and_microsoft_software(): void
    {
        $this->seed(PcPartsSeeder::class);
        $staff = $this->staffUser();
        $parts = CustomPcComponent::query()
            ->whereIn('sku', ['DEMO-CPU-001', 'DEMO-MB-001', 'DEMO-OS-W11H-001', 'DEMO-SW-M365-001', 'DEMO-USB-EXT-001'])
            ->get()
            ->keyBy('sku');

        $this->actingAs($staff)->post(route('billing.store'), [
            'custom_pc_build' => 1,
            'type' => 'quotation',
            'customer_name' => 'Software bundle customer',
            'customer_email' => 'software-bundle@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 6,
            'items' => $parts->map(fn (CustomPcComponent $part): array => [
                'custom_pc_component_id' => $part->id,
                'quantity' => 1,
                'unit_cost' => $part->cost_price,
                'unit_price' => $part->selling_price,
            ])->values()->all(),
        ])->assertSessionHasNoErrors();

        $quote = BillingDocument::query()->where('customer_email', 'software-bundle@example.test')->firstOrFail();
        $this->assertSame(5, $quote->items()->count());
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'description' => 'Microsoft Windows 11 Home license (demo estimate)',
        ]);
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'description' => 'Microsoft 365 Personal subscription (demo estimate)',
        ]);
        $this->assertDatabaseHas('billing_document_items', [
            'billing_document_id' => $quote->id,
            'custom_pc_component_id' => $parts['DEMO-USB-EXT-001']->id,
            'inventory_part_id' => null,
            'description' => 'USB 3.0 extension cable (2 m)',
        ]);
    }

    public function test_custom_pc_quotation_rejects_mismatched_cpu_and_motherboard_sockets(): void
    {
        $this->seed(PcPartsSeeder::class);
        $staff = $this->staffUser();
        $am5Cpu = CustomPcComponent::query()->where('sku', 'DEMO-CPU-001')->firstOrFail();
        $intelBoard = CustomPcComponent::query()->where('sku', 'DEMO-MB-002')->firstOrFail();

        $this->actingAs($staff)->post(route('billing.store'), [
            'type' => 'quotation',
            'customer_name' => 'Incompatible build customer',
            'customer_email' => 'incompatible-build@example.test',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 6,
            'items' => [
                ['custom_pc_component_id' => $am5Cpu->id, 'quantity' => 1, 'unit_price' => 799],
                ['custom_pc_component_id' => $intelBoard->id, 'quantity' => 1, 'unit_price' => 679],
            ],
        ])->assertSessionHasErrors([
            'items.0.custom_pc_component_id',
            'items.1.custom_pc_component_id',
        ]);

        $this->assertDatabaseMissing('billing_documents', [
            'customer_email' => 'incompatible-build@example.test',
        ]);
    }

    public function test_sign_in_to_buy_adds_the_product_to_the_customer_cart(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $product = InventoryPart::query()->create([
            'name' => 'Sign-in purchase product',
            'sku' => 'SHOP-SIGNIN-01',
            'type' => 'other',
            'selling_price' => 100,
            'cost_price' => 50,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->get(route('shop.products.purchase', $product))
            ->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('shop.products.purchase', $product));
        $this->get(route('shop.products.purchase', $product))
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('shop_cart', [$product->id => 1]);
    }

    public function test_staff_can_manage_products_browse_paginated_list_and_grid(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user)->get(route('shop.products.create'))
            ->assertOk()
            ->assertSee('Opening stock')
            ->assertSee('Ready-built PC')
            ->assertSee('To list a completed desktop');
        $this->actingAs($user)->post(route('shop.products.store'), [
            'name' => 'NVMe SSD',
            'sku' => 'SHOP-SSD-01',
            'type' => 'storage',
            'description' => 'Fast storage.',
            'cost_price' => 80,
            'selling_price' => 120,
            'stock_quantity' => 5,
            'reorder_level' => 1,
            'is_for_sale' => '1',
        ])->assertRedirect(route('shop.products.index'));

        $product = InventoryPart::query()->firstOrFail();
        $product->update(['images' => ['shop-products/test-product.jpg']]);
        $this->assertTrue($product->is_for_sale);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $product->id,
            'quantity_change' => 5,
            'quantity_after' => 5,
        ]);
        $this->actingAs($user)->get(route('shop.products.edit', $product))
            ->assertOk()
            ->assertSee('Current stock');
        $this->actingAs($user)->put(route('shop.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'type' => $product->type,
            'description' => 'Fast storage with warranty.',
            'cost_price' => 80,
            'selling_price' => 120,
            'reorder_level' => 1,
            'is_for_sale' => '1',
        ])->assertRedirect(route('shop.products.show', $product));

        $this->actingAs($user)->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee('id="shop-products-table"', false)
            ->assertSee('aria-label="Product layout"', false)
            ->assertSee('data-datatable', false)
            ->assertSee(route('shop.products.datatable'), false)
            ->assertSee('shop-stock-modal', false)
            ->assertSee(route('shop.custom-pc-builder'), false)
            ->assertSee(route('shop.products.index', ['view' => 'grid']), false)
            ->assertDontSee('Product grid');
        $this->actingAs($user)->getJson(route('shop.products.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.sku', 'SHOP-SSD-01')
            ->assertJsonPath('data.0.product', fn (string $product): bool => str_contains($product, '<img ') && str_contains($product, 'shop-products/test-product.jpg'))
            ->assertJsonPath('data.0.actions', fn (string $actions): bool => str_contains($actions, 'data-bs-target="#shop-stock-modal"'));
        $this->actingAs($user)->get(route('shop.products.index', ['view' => 'grid']))
            ->assertOk()
            ->assertSee('aria-label="Product layout"', false)
            ->assertSee('NVMe SSD')
            ->assertDontSee('Add to cart');
        $this->actingAs($user)->get(route('shop.products.index', ['view' => 'grid', 'type' => 'storage']))
            ->assertOk()
            ->assertSee('NVMe SSD');
        $this->actingAs($user)->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('Fast storage with warranty.');
    }

    public function test_customer_can_create_chip_sandbox_order_from_cart_and_staff_orders_use_datatables(): void
    {
        Notification::fake();
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create(['email' => 'shop@example.test']);
        $user->assignRole('customer');
        $notifiedAdmin = User::factory()->create();
        $notifiedAdmin->assignRole('admin');
        $customer = Customer::query()->create([
            'name' => 'Shop customer',
            'email' => 'shop@example.test',
            'phone' => '0123456789',
        ]);
        $product = InventoryPart::query()->create([
            'name' => 'USB keyboard',
            'sku' => 'SHOP-KEY-01',
            'type' => 'peripheral',
            'selling_price' => 45,
            'cost_price' => 20,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        config([
            'services.chip.enabled' => true,
            'services.chip.secret_key' => 'live-secret',
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.brand_id' => 'live-brand',
            'services.chip.test_brand_id' => 'test-brand',
            'services.chip.api_url' => 'https://gate.chip-in.asia/api/v1',
            'services.chip.currency' => 'MYR',
            'services.chip.test_mode' => false,
            'services.chip.live_enabled' => false,
        ]);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'purchase-shop-1',
                'checkout_url' => 'https://gate.chip-in.asia/checkout/shop-1',
            ]),
            'gate.chip-in.asia/api/v1/purchases/purchase-shop-1/' => Http::response([
                'id' => 'purchase-shop-1',
                'status' => 'failed',
            ]),
        ]);
        $this->actingAs($user);

        $this->post(route('shop.cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('shop.cart'));
        $this->get(route('shop.cart'))->assertOk()->assertSee('USB keyboard');
        $this->get(route('shop.checkout'))->assertOk()->assertSee('Order summary');
        $this->post(route('shop.checkout.place'), [
            'customer_id' => Customer::query()->create([
                'name' => 'Unrelated customer',
                'email' => 'other@example.test',
            ])->id,
            'customer_address' => '1 Main Street',
        ])->assertRedirect('https://gate.chip-in.asia/checkout/shop-1');
        Notification::assertSentTo(
            $notifiedAdmin,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'New shop order',
        );

        $order = ShopOrder::query()->with('items')->firstOrFail();
        $this->assertSame('SHOP-'.now()->format('Y').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT), $order->order_number);
        $this->assertSame('pending', $order->payment_status);
        $this->assertTrue($order->chip_test_mode);
        $this->assertSame(90.0, (float) $order->total);
        $this->assertSame(2, $order->items->firstOrFail()->quantity);
        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('1 Main Street', $order->customer_address);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://gate.chip-in.asia/api/v1/purchases/'
            && str_contains($request->header('Authorization')[0] ?? '', 'test-secret')
            && $request['client']['full_name'] === $order->customer_name
            && $request['brand_id'] === 'test-brand');
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $product->id,
            'reference' => $order->order_number,
            'quantity_change' => -2,
        ]);

        $this->actingAs($notifiedAdmin)->get(route('shop.orders.index'))
            ->assertOk()
            ->assertSee('data-datatable', false)
            ->assertSee('Update status')
            ->assertDontSee('Order status board')
            ->assertDontSee('Customer status preview');
        $this->get(route('shop.orders.index'))->assertSee('Update status');
        $this->getJson(route('shop.orders.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.order', fn (string $orderLink): bool => str_contains($orderLink, $order->order_number))
            ->assertJsonPath('data.0.actions', fn (string $actions): bool => str_contains($actions, 'Awaiting payment'));
        $this->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('1 Main Street');
        $this->get(route('shop.orders.status-board'))->assertRedirect(route('shop.orders.index'));
        $this->getJson(route('shop.orders.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.actions', fn (string $actions): bool => str_contains($actions, 'Awaiting payment'));
        $this->get('/shop/orders/customer-preview')->assertNotFound();
        $this->get(route('shop.chip.return', $order->uuid))
            ->assertRedirect(route('shop.orders.show', $order))
            ->assertSessionHas('info');
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertFalse($order->fresh()->stock_reserved);
        $this->get(route('shop.chip.return', $order->uuid));
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_chip_callback_marks_shop_order_paid_idempotently(): void
    {
        ChipSetting::setTestMode(true);
        Notification::fake();
        $actor = $this->staffUser();
        $notifiedAdmin = User::factory()->create();
        $notifiedAdmin->assignRole('admin');
        $product = InventoryPart::query()->create([
            'name' => 'Reserved mouse',
            'sku' => 'SHOP-MOUSE-01',
            'type' => 'peripheral',
            'selling_price' => 35,
            'cost_price' => 15,
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $order = ShopOrder::query()->create([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'SHOP-'.now()->format('Y').'-000001',
            'customer_name' => 'Callback customer',
            'customer_email' => 'callback@example.test',
            'user_id' => $actor->id,
            'status' => 'pending_payment',
            'payment_status' => 'pending',
            'stock_reserved' => true,
            'provider_purchase_id' => 'chip-shop-callback-1',
            'chip_test_mode' => true,
            'subtotal' => 35,
            'total' => 35,
        ]);
        $order->items()->create([
            'inventory_part_id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 35,
            'line_total' => 35,
        ]);
        $body = json_encode(['id' => 'chip-shop-callback-1'], JSON_THROW_ON_ERROR);
        $this->mock(ChipCollect::class, function ($mock) use ($body): void {
            $mock->shouldReceive('verifyCallback')->twice()->with($body, 'valid-signature', true)->andReturnTrue();
            $mock->shouldReceive('purchase')->twice()->with('chip-shop-callback-1', true)->andReturn([
                'id' => 'chip-shop-callback-1',
                'status' => 'paid',
            ]);
        });
        $callback = fn () => $this->call(
            'POST',
            route('webhooks.chip.shop', $order->uuid),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => 'valid-signature'],
            $body,
        );

        $callback()->assertOk();
        $callback()->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertFalse($order->fresh()->stock_reserved);
        Notification::assertSentTo(
            $notifiedAdmin,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Shop order paid',
        );
    }

    public function test_paid_order_status_updates_notify_other_admins(): void
    {
        Notification::fake();
        $actor = $this->staffUser();
        $recipient = User::factory()->create();
        $recipient->assignRole('admin');
        $order = ShopOrder::query()->create([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'SHOP-'.now()->format('Y').'-000123',
            'customer_name' => 'Status customer',
            'customer_email' => 'status@example.test',
            'user_id' => $actor->id,
            'status' => 'paid',
            'payment_status' => 'paid',
            'stock_reserved' => false,
            'subtotal' => 20,
            'total' => 20,
        ]);

        $this->actingAs($actor)->patch(route('shop.orders.status', $order), ['status' => 'processing'])
            ->assertRedirect(route('shop.orders.index'));

        $this->assertSame('processing', $order->fresh()->status);
        $this->patch(route('shop.orders.tracking-number', $order), [
            'tracking_number' => 'MY-STAFF-TRACK-123',
        ])->assertRedirect(route('shop.orders.show', $order));
        $this->assertSame('MY-STAFF-TRACK-123', $order->fresh()->tracking_number);
        Notification::assertSentTo(
            $recipient,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Shop order status updated',
        );
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
    }

    public function test_customer_can_view_manual_tracking_for_their_own_orders_without_a_courier_lookup(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');
        $legacyOrderCreator = User::factory()->create();
        $order = ShopOrder::query()->create([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'SHOP-'.now()->format('Y').'-000201',
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'user_id' => $legacyOrderCreator->id,
            'tracking_number' => 'MY-CUSTOMER-TRACK-201',
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 100,
            'total' => 100,
        ]);
        $otherOrder = ShopOrder::query()->create([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'SHOP-'.now()->format('Y').'-000202',
            'customer_name' => $otherCustomer->name,
            'customer_email' => $otherCustomer->email,
            'user_id' => $otherCustomer->id,
            'tracking_number' => 'MY-OTHER-TRACK-202',
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 100,
            'total' => 100,
        ]);
        Http::fake();

        $this->actingAs($customer)->get(route('shop.my-orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee($otherOrder->order_number);
        $this->get(route('shop.my-orders.show', $order))
            ->assertOk()
            ->assertSee('MY-CUSTOMER-TRACK-201')
            ->assertSee('Live tracking updates are not available here.')
            ->assertDontSee('Refresh tracking');
        $this->post('/shop/my-orders/'.$order->id.'/tracking')->assertNotFound();
        $this->get(route('shop.my-orders.show', $otherOrder))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_tracking_page_explains_manual_tracking_without_a_third_party_lookup(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        Http::fake();

        $this->actingAs($customer)->get(route('shop.tracking'))
            ->assertOk()
            ->assertSee('Track a parcel')
            ->assertSee('we’ll add the tracking number to its details')
            ->assertSee('We do not fetch live tracking updates here.');
        $this->post('/shop/tracking', ['tracking_number' => 'MY-LOOKUP-301'])->assertMethodNotAllowed();
        Http::assertNothingSent();
    }

    public function test_shop_demo_seeder_populates_sample_orders_idempotently(): void
    {
        $staff = User::factory()->create(['email' => 'test@example.com']);
        foreach ([
            ['name' => 'Avery Tan', 'email' => 'avery.tan@example.test'],
            ['name' => 'Daniel Lim', 'email' => 'daniel.lim@example.test'],
        ] as $customer) {
            Customer::query()->create($customer);
        }
        foreach ([
            ['sku' => 'DEMO-CPU-001', 'name' => 'Desktop processor'],
            ['sku' => 'DEMO-RAM-001', 'name' => 'DDR5 memory kit'],
            ['sku' => 'DEMO-NVME-001', 'name' => '512GB NVMe SSD'],
            ['sku' => 'DEMO-KB-001', 'name' => 'USB keyboard'],
            ['sku' => 'DEMO-MOUSE-001', 'name' => 'USB optical mouse'],
        ] as $part) {
            InventoryPart::query()->create([
                ...$part,
                'type' => 'other',
                'selling_price' => 50,
                'cost_price' => 25,
                'stock_quantity' => 5,
                'reorder_level' => 1,
                'is_for_sale' => true,
            ]);
        }

        $this->seed(ShopDemoSeeder::class);
        $this->seed(ShopDemoSeeder::class);

        $this->assertSame(5, ShopOrder::query()->where('order_number', 'like', 'SHOP-DEMO-ORDER-%')->count());
        $this->assertDatabaseHas('shop_orders', [
            'order_number' => 'SHOP-DEMO-ORDER-003',
            'status' => 'processing',
            'payment_status' => 'paid',
        ]);
        $this->assertSame(5, ShopOrderItem::query()->count());
        $this->assertSame(25, InventoryPart::query()->sum('stock_quantity'));
        $this->assertNotNull($staff->fresh());
    }

    public function test_pc_parts_seeder_keeps_demo_components_out_of_inventory_and_is_idempotent(): void
    {
        $part = InventoryPart::query()->create([
            'sku' => 'DEMO-CPU-001',
            'name' => 'Existing processor stock',
            'type' => 'cpu',
            'selling_price' => 799,
            'cost_price' => 650,
            'stock_quantity' => 5,
            'reorder_level' => 2,
            'is_for_sale' => false,
        ]);

        $this->seed(PcPartsSeeder::class);
        $this->seed(PcPartsSeeder::class);

        $this->assertFalse($part->fresh()->is_for_sale);
        $this->assertSame(5, $part->fresh()->stock_quantity);
        $this->assertNull($part->fresh()->specification('Socket'));
        $this->assertDatabaseHas('custom_pc_components', [
            'sku' => 'DEMO-CPU-001',
            'name' => 'AMD Ryzen 5 7600 processor',
            'type' => 'cpu',
        ]);
        $this->assertDatabaseHas('custom_pc_components', [
            'sku' => 'DEMO-CPU-002',
            'name' => 'Intel Core i5-12400F processor',
            'type' => 'cpu',
        ]);
        $this->assertDatabaseHas('custom_pc_components', [
            'sku' => 'DEMO-MB-002',
            'name' => 'B760M LGA1700 motherboard (DDR5)',
            'type' => 'motherboard',
        ]);
        $this->assertSame(0, InventoryPart::query()->whereIn('sku', ['DEMO-CPU-002', 'DEMO-MB-002'])->count());
        $this->assertSame(1, CustomPcComponent::query()->where('sku', 'DEMO-CPU-002')->count());
    }

    public function test_staff_can_add_and_remove_part_quantity_from_the_product_list_modal(): void
    {
        $user = $this->staffUser();
        $part = InventoryPart::query()->create([
            'name' => 'Modal stock part',
            'sku' => 'SHOP-MODAL-001',
            'type' => 'other',
            'selling_price' => 15,
            'cost_price' => 8,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);
        $this->actingAs($user)
            ->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee('id="shop-stock-modal"', false);
        $this->actingAs($user)->getJson(route('shop.products.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.actions', fn (string $actions): bool => str_contains($actions, 'Adjust stock'));

        $this->post(route('shop.products.stock', $part), [
            'direction' => 'receive',
            'quantity' => 3,
            'note' => 'Restocked',
            'view' => 'list',
            'search' => 'Modal',
            'type' => 'other',
            'sale' => 'yes',
            'sort' => 'name',
        ])->assertRedirect(route('shop.products.index', [
            'search' => 'Modal',
            'type' => 'other',
            'sale' => 'yes',
            'sort' => 'name',
        ]));

        $this->assertSame(7, $part->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $part->id,
            'type' => 'received',
            'quantity_change' => 3,
            'quantity_after' => 7,
            'note' => 'Restocked',
        ]);

        $this->post(route('shop.products.stock', $part), [
            'direction' => 'use',
            'quantity' => 2,
            'note' => 'Damaged',
            'view' => 'grid',
        ])->assertRedirect(route('shop.products.index', ['view' => 'grid']));

        $this->assertSame(5, $part->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $part->id,
            'type' => 'used',
            'quantity_change' => -2,
            'quantity_after' => 5,
            'note' => 'Damaged',
        ]);

        $this->from(route('shop.products.index'))->post(route('shop.products.stock', $part), [
            'direction' => 'use',
            'quantity' => 6,
            'view' => 'list',
        ])->assertRedirect(route('shop.products.index'))->assertSessionHasErrors('quantity');
        $this->assertSame(5, $part->fresh()->stock_quantity);
    }

    public function test_only_customer_navbar_shows_the_shopping_cart_item_count(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('customer');
        $product = InventoryPart::query()->create([
            'name' => 'USB mouse',
            'sku' => 'SHOP-MOUSE-01',
            'type' => 'peripheral',
            'selling_price' => 25,
            'cost_price' => 10,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->actingAs($this->staffUser())->get('/')
            ->assertDontSee('data-cart-count', false)
            ->assertDontSee('data-shop-cart-button', false)
            ->assertSee('Go to panel');

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('0 items')
            ->assertSee('Go to panel')
            ->assertSee('id="guest-account-menu"', false)
            ->assertSee('id="guest-mobile-account-menu"', false)
            ->assertSee('data-bs-target="#guestMobileAccountModal"', false)
            ->assertSee('id="guestMobileAccountModal"', false)
            ->assertSee('id="navbarDropdownNotificationMobile"', false)
            ->assertSee('data-cart-preview-list', false)
            ->assertDontSee('data-shop-cart-button', false)
            ->assertSee('Cart')
            ->assertSee('position: static !important;', false)
            ->assertSee('flex-direction: column;', false);

        $this->get(route('shop.panel'))
            ->assertOk()
            ->assertSee('html.navbar-vertical-collapsed .navbar-vertical.navbar-expand-xl + .content .navbar-top', false)
            ->assertSee('padding-left: 1rem;', false)
            ->assertSee('data-navbar-settings-button', false)
            ->assertSee('data-shop-cart-button', false)
            ->assertSee('data-cart-preview-list', false)
            ->assertSee('data-cart-preview-empty', false)
            ->assertSee('View full cart')
            ->assertSee('btn btn-primary btn-sm w-100', false)
            ->assertSee('btn shop-product-details-button btn-sm w-100', false)
            ->assertSee('--falcon-btn-bg: #ffb51b', false);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-shop-cart-button', false)
            ->assertSee('id="navbarDropdownCart"', false)
            ->assertSee('id="navbarMobileCartButton"', false)
            ->assertSee('data-bs-target="#navbarMobileCartModal"', false)
            ->assertSee('id="navbarMobileCartModal"', false)
            ->assertDontSee('<a class="dropdown-item" href="'.route('shop.cart').'"', false)
            ->assertSee('cart-preview-modal', false)
            ->assertSee('id="navbarDropdownNotification"', false);

        $this->get(route('shop.cart'))
            ->assertOk()
            ->assertSee('data-shop-cart-button', false)
            ->assertDontSee('data-fa-transform', false)
            ->assertSee('notification-indicator-number', false);

        $this->post(route('shop.cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('shop.cart'));

        $this->get(route('shop.panel'))
            ->assertOk()
            ->assertSee('Shopping cart, 2 items')
            ->assertSee('data-cart-preview-item="'.$product->id.'"', false)
            ->assertSee('USB mouse');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Shopping cart, 2 items')
            ->assertSee('data-cart-preview-item="'.$product->id.'"', false)
            ->assertSee('USB mouse');

        $this->get('/')
            ->assertOk()
            ->assertSee('Go to panel')
            ->assertSee('data-cart-preview-item="'.$product->id.'"', false)
            ->assertSee('USB mouse')
            ->assertSee('View full cart');

        $response = $this->get(route('shop.cart'));
        $response->assertOk()
            ->assertSee('Shopping cart, 2 items');
        $this->assertMatchesRegularExpression(
            '/class="notification-indicator-number[^"]*"[^>]*>\s*2\s*</',
            $response->getContent(),
        );

        config(['services.shop.maintenance' => true]);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-shop-cart-button', false);
    }

    public function test_adding_a_product_asynchronously_returns_the_updated_cart_count(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('customer');
        $product = InventoryPart::query()->create([
            'name' => 'USB webcam',
            'sku' => 'SHOP-CAM-01',
            'type' => 'peripheral',
            'selling_price' => 75,
            'cost_price' => 35,
            'stock_quantity' => 5,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]);

        $this->actingAs($user)->postJson(route('shop.cart.add', $product), ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('message', 'Product added to cart.')
            ->assertJsonPath('cartCount', 2)
            ->assertJsonPath('cartPreview.0.id', $product->id)
            ->assertJsonPath('cartPreview.0.name', $product->name)
            ->assertJsonPath('cartPreview.0.quantity', 2);
    }

    public function test_cart_dropdown_previews_only_the_three_most_recent_items(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('customer');

        $products = collect(range(1, 4))->map(fn (int $number) => InventoryPart::query()->create([
            'name' => "Cart preview item {$number}",
            'sku' => "CART-PREVIEW-{$number}",
            'type' => 'peripheral',
            'selling_price' => 25 * $number,
            'cost_price' => 10 * $number,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_for_sale' => true,
        ]));

        $response = $this->actingAs($user)
            ->withSession(['shop_cart' => $products->mapWithKeys(fn (InventoryPart $product): array => [$product->id => 1])->all()])
            ->get(route('shop.panel'))
            ->assertOk()
            ->assertSee('Shopping cart, 4 items')
            ->assertSee('View full cart');

        preg_match_all('/data-cart-preview-item="(\d+)"/', $response->getContent(), $previewItemMatches);
        $this->assertSame(
            $products->slice(1)->reverse()->pluck('id')->all(),
            array_map('intval', $previewItemMatches[1]),
        );
    }

    private function staffUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
