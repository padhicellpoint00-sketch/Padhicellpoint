<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirectSellingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $admin;
    private Brand $brand;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Padhi Cell Point',
            'slug' => 'padhi-cell-point',
            'email' => 'padhicellpoint00@gmail.com',
            'status' => 'active',
        ]);

        $company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Padhi Cell Point',
            'legal_name' => 'Padhi Cell Point',
            'state' => 'Odisha',
            'state_code' => '21',
            'invoice_prefix' => 'PCP',
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $company->id,
            'name' => 'Padhi Cell Point Main Store',
            'code' => 'PCP-01',
            'state' => 'Odisha',
            'state_code' => '21',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Super Admin',
            'email' => 'padhicellpoint00@gmail.com',
            'password' => Hash::make('Padhi@2005'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
        ]);

        $this->brand = Brand::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Apple',
            'slug' => 'apple',
            'is_active' => true,
        ]);

        app(AccountingService::class)->getOrCreateAccounts($this->tenant->id, $this->branch->id);
    }

    public function test_admin_can_add_and_update_product_with_direct_stock_and_sell_without_imei(): void
    {
        $this->actingAs($this->admin);

        // 1. Add new smartphone directly with stock_quantity = 5 (no IMEI required)
        $response = $this->post(route('products.store'), [
            'name' => 'iPhone 16 Pro Max 256GB',
            'type' => 'serialized',
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'purchase_price' => 110000,
            'selling_price' => 139900,
            'mrp' => 144900,
            'gst_rate' => '18.00',
            'stock_quantity' => 5,
            'min_stock' => 1,
            'warranty_months' => 12,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::withoutGlobalScope('tenant')
            ->where('name', 'iPhone 16 Pro Max 256GB')
            ->firstOrFail();

        $this->assertEquals(5, $product->totalStockForBranch($this->branch->id));

        // 2. Storefront shows In Stock and allows direct Add to Cart
        $this->get(route('shop.show', $product->id))
            ->assertOk()
            ->assertSee('In Stock')
            ->assertDontSee('IMEI verification');

        $this->post(route('shop.cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        // 3. Edit product stock_quantity directly to 8
        $this->put(route('products.update', $product->id), [
            'name' => 'iPhone 16 Pro Max 256GB',
            'type' => 'serialized',
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'purchase_price' => 110000,
            'selling_price' => 139900,
            'mrp' => 144900,
            'gst_rate' => '18.00',
            'stock_quantity' => 8,
            'min_stock' => 1,
            'warranty_months' => 12,
        ])->assertRedirect(route('products.index'));

        $this->assertEquals(8, $product->fresh()->totalStockForBranch($this->branch->id));

        // 4. POS Search returns non-serialized flags for direct qty billing
        $this->getJson(route('pos.search', ['q' => 'iPhone 16 Pro Max']))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'iPhone 16 Pro Max 256GB',
                'is_serialized' => false,
                'stock' => 8,
            ]);

        // 5. Direct POS Sale of 2 smartphones WITHOUT IMEIs succeeds and leaves 6 in stock
        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Walk-in Buyer',
            'phone' => '9876543210',
            'state' => 'Odisha',
            'state_code' => '21',
        ]);

        $sale = app(SaleService::class)->processSale([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'user_id' => $this->admin->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 139900,
                ],
            ],
            'payments' => [
                ['payment_method' => 'cash', 'amount' => 330164],
            ],
        ]);

        $this->assertNotNull($sale);
        $balance = StockBalance::withoutGlobalScope('tenant')
            ->where('branch_id', $this->branch->id)
            ->where('product_id', $product->id)
            ->first();
        $this->assertEquals(6, (int) $balance->quantity);
    }

    public function test_legacy_imei_and_warranty_routes_redirect_cleanly(): void
    {
        $this->actingAs($this->admin);

        $this->get('/imei')->assertRedirect('/inventory');
        $this->get('/warranty')->assertRedirect('/shop');
    }
}
