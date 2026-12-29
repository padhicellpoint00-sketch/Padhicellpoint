<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\ExchangeTransaction;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Tenant;
use App\Models\UsedDevice;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnlineOrderApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $admin;
    private Product $product;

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
            'phone' => '+91 98273 75875',
            'state' => 'Odisha',
            'state_code' => '21',
            'invoice_prefix' => 'PCP',
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $company->id,
            'name' => 'Padhi Cell Point Store',
            'code' => 'PCP-01',
            'phone' => '+91 98273 75875',
            'state' => 'Odisha',
            'state_code' => '21',
            'is_main' => true,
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

        $cat = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Samsung',
            'slug' => 'samsung',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'name' => 'Galaxy S25 Ultra',
            'type' => 'serialized',
            'purchase_price' => 95000,
            'selling_price' => 119999,
            'mrp' => 129999,
            'gst_rate' => 18,
            'is_active' => true,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
        ]);

        app(AccountingService::class)->getOrCreateAccounts($this->tenant->id, $this->branch->id);
    }

    public function test_customer_order_reaches_admin_and_can_be_approved_into_invoice(): void
    {
        // Customer browses storefront and sees new WhatsApp number
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('wa.me/919827375875');

        // Customer adds product and places order
        $this->post(route('shop.cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('shop.checkout.store'), [
            'customer_name' => 'Suresh Swain',
            'customer_phone' => '9876543210',
            'address' => 'Main Road, Cuttack',
            'city' => 'Cuttack',
            'pincode' => '753001',
            'payment_method' => 'cod',
        ])->assertRedirect(route('shop.orders'));

        $order = OnlineOrder::withoutGlobalScope('tenant')->firstOrFail();
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('Suresh Swain', $order->customer_name);

        // Customer initially sees Pending Admin Approval
        $this->get(route('shop.orders'))
            ->assertOk()
            ->assertSee('Pending Admin Approval');

        // Admin sees the pending order in /orders & dashboard
        $this->actingAs($this->admin);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 Pending Approval');

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Suresh Swain');

        // Admin approves and generates GST Invoice
        $this->post(route('orders.approve', $order->id), [
            'action' => 'approve_and_bill',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals('completed', $order->status);
        $this->assertNotNull($order->sale_id);

        // Stock reduced from 5 to 3
        $stock = StockBalance::withoutGlobalScope('tenant')
            ->where('product_id', $this->product->id)
            ->value('quantity');
        $this->assertEquals(3, (int) $stock);
    }

    public function test_admin_can_approve_customer_sell_request(): void
    {
        $this->post(route('shop.sell.store'), [
            'customer_name' => 'Ramesh Patra',
            'customer_phone' => '9123456789',
            'branch_id' => $this->branch->id,
            'old_brand' => 'OnePlus',
            'old_model' => 'OnePlus 12 256GB',
            'condition_screen' => 'Flawless',
            'condition_battery' => 'Healthy',
            'condition_body' => 'Like New',
            'functional_status' => 'Fully Functional',
            'estimated_value' => 38000,
        ])->assertRedirect(route('shop.sell'));

        $exchange = ExchangeTransaction::withoutGlobalScope('tenant')->firstOrFail();
        $this->assertEquals('pending', $exchange->status);

        $this->actingAs($this->admin);
        $this->post(route('exchange.approve', $exchange->id), [
            'approved_value' => 37500,
            'expected_selling_price' => 45000,
            'grading' => 'A_flawless',
        ])->assertRedirect();

        $this->assertEquals('approved', $exchange->fresh()->status);
        $this->assertTrue(UsedDevice::withoutGlobalScope('tenant')->where('exchange_id', $exchange->id)->exists());
    }
}
