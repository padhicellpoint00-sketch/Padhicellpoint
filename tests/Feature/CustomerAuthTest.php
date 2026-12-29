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
use App\Services\StorefrontCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Company $company;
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

        $this->company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Padhi Cell Point',
            'legal_name' => 'Padhi Cell Point',
            'phone' => '+91 98273 75875',
            'state' => 'Odisha',
            'state_code' => '21',
            'invoice_prefix' => 'PCP',
        ]);

        $this->admin = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => null,
            'name' => 'Super Admin',
            'email' => 'padhicellpoint00@gmail.com',
            'password' => Hash::make('Padhi@2005'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'OnePlus',
            'slug' => 'oneplus',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'OnePlus 13 5G',
            'sku' => 'OP13-256',
            'type' => 'serialized',
            'purchase_price' => 58000,
            'selling_price' => 64999,
            'mrp' => 69999,
            'gst_rate' => 18,
            'is_active' => true,
        ]);

        StorefrontCatalogService::bustCache($this->tenant->id);
    }

    public function test_customer_register_logout_and_login_preserves_orders_repairs_sell_and_profile(): void
    {
        $branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Main Market Shop',
            'code' => 'PCP-01',
            'phone' => '+91 98273 75875',
            'is_main' => true,
            'is_active' => true,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $this->product->id,
            'quantity' => 4,
        ]);

        StorefrontCatalogService::bustCache($this->tenant->id);

        // 1. Register a customer account
        $this->post(route('shop.register.post'), [
            'name' => 'Raja Mandangi',
            'phone' => '9876543210',
            'email' => 'raja@example.com',
            'password' => 'pass1234',
            'password_confirmation' => 'pass1234',
            'address' => 'Station Square',
            'city' => 'Rayagada',
            'pincode' => '765001',
        ])->assertRedirect(route('shop.account'));

        $this->assertTrue(Auth::guard('customer')->check());
        $this->assertFalse(Auth::guard('web')->check());

        // 2. Update profile address
        $this->post(route('shop.account.update'), [
            'name' => 'Raja Mandangi',
            'email' => 'raja@example.com',
            'address' => 'New Colony Lane 2',
            'city' => 'Rayagada',
            'pincode' => '765002',
        ])->assertRedirect();

        // 3. Place Online Order, Book Repair, Submit Sell Old Phone while logged in
        $this->post(route('shop.cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('shop.checkout.store'), [
            'customer_name' => 'Raja Mandangi',
            'customer_phone' => '9876543210',
            'address' => 'New Colony Lane 2',
            'city' => 'Rayagada',
            'pincode' => '765002',
            'payment_method' => 'cod',
        ])->assertRedirect(route('shop.orders'));

        $this->post(route('shop.repair.store'), [
            'customer_name' => 'Raja Mandangi',
            'customer_phone' => '9876543210',
            'branch_id' => $branch->id,
            'brand' => 'OnePlus',
            'model' => 'OnePlus 11R',
            'issue_type' => 'Battery Replacement',
            'reported_problem' => 'Fast battery drain',
            'service_mode' => 'walk_in_30min',
            'warranty_status' => 'out_of_warranty',
        ])->assertRedirect();

        $this->post(route('shop.sell.store'), [
            'customer_name' => 'Raja Mandangi',
            'customer_phone' => '9876543210',
            'branch_id' => $branch->id,
            'old_brand' => 'Xiaomi',
            'old_model' => 'Redmi Note 12 Pro',
            'old_storage' => '128GB',
            'condition_screen' => 'Flawless',
            'condition_battery' => 'Healthy',
            'condition_body' => 'Like New',
            'functional_status' => 'Fully Functional',
        ])->assertRedirect(route('shop.sell'));

        // 4. Logout clears session and hides account page behind login redirect
        $this->post(route('shop.logout'))->assertRedirect(route('shop.index'));
        $this->assertFalse(Auth::guard('customer')->check());
        $this->get(route('shop.account'))->assertRedirect(route('shop.login'));

        // 5. Log back in with mobile number -> all orders, repairs, sell requests & saved address persist
        $this->post(route('shop.login.post'), [
            'login' => '9876543210',
            'password' => 'pass1234',
        ])->assertRedirect(route('shop.account'));

        $this->assertTrue(Auth::guard('customer')->check());

        $this->get(route('shop.account'))
            ->assertOk()
            ->assertSee('Raja Mandangi')
            ->assertSee('New Colony Lane 2')
            ->assertSee('OnePlus 13 5G')
            ->assertSee('OnePlus 11R')
            ->assertSee('Redmi Note 12 Pro');

        $this->get(route('shop.orders'))
            ->assertOk()
            ->assertSee('OnePlus 13 5G');
    }

    public function test_guest_customer_claiming_account_retains_prior_orders(): void
    {
        $branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Padhi Main Branch',
            'code' => 'PMB',
            'is_main' => true,
            'is_active' => true,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        StorefrontCatalogService::bustCache($this->tenant->id);

        // Place guest order first (creates unpassworded Customer record)
        $this->post(route('shop.cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ]);

        $this->post(route('shop.checkout.store'), [
            'customer_name' => 'Bikash Patra',
            'customer_phone' => '9937001122',
            'address' => 'Hospital Road',
            'city' => 'Gunupur',
            'pincode' => '765022',
            'payment_method' => 'cod',
        ])->assertRedirect(route('shop.orders'));

        // Later register with the same phone number
        $this->post(route('shop.register.post'), [
            'name' => 'Bikash Patra',
            'phone' => '9937001122',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
        ])->assertRedirect(route('shop.account'));

        $this->assertEquals(1, Customer::withoutGlobalScope('tenant')->where('phone', '9937001122')->count());

        $this->get(route('shop.account'))
            ->assertOk()
            ->assertSee('OnePlus 13 5G');
    }

    public function test_admin_branch_crud_and_zero_branch_safety(): void
    {
        // Admin dashboard and storefront both work cleanly with 0 branches
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No Store Branches Added Yet');

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Padhi Cell Point');

        // Admin adds two branches
        $this->actingAs($this->admin)
            ->post(route('settings.branches.store'), [
                'name' => 'Rayagada Main Showroom',
                'code' => 'RGD-01',
                'phone' => '9827375875',
                'address' => 'Main Road',
                'city' => 'Rayagada',
                'state' => 'Odisha',
                'pincode' => '765001',
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('settings.branches.store'), [
                'name' => 'Gunupur Service Hub',
                'code' => 'GNP-02',
                'phone' => '9827375875',
                'address' => 'College Chowk',
                'city' => 'Gunupur',
                'state' => 'Odisha',
                'pincode' => '765022',
            ])->assertRedirect();

        $first = Branch::where('code', 'RGD-01')->firstOrFail();
        $second = Branch::where('code', 'GNP-02')->firstOrFail();
        $this->assertTrue($first->is_main);
        $this->assertFalse($second->is_main);

        // Switch main branch to second
        $this->actingAs($this->admin)
            ->post(route('settings.branches.main', $second->id))
            ->assertRedirect();

        $this->assertTrue($second->fresh()->is_main);
        $this->assertFalse($first->fresh()->is_main);

        // Remove first branch
        $this->actingAs($this->admin)
            ->delete(route('settings.branches.destroy', $first->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('branches', ['id' => $first->id]);
        $this->assertDatabaseHas('branches', ['id' => $second->id, 'is_main' => true]);

        // Even removing last branch works cleanly without breaking Admin dashboard
        $this->actingAs($this->admin)
            ->delete(route('settings.branches.destroy', $second->id))
            ->assertRedirect();

        $this->assertEquals(0, Branch::count());
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
    }
}
