<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Product $phone;
    private Product $accessory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Webotapp Mobiles',
            'slug' => 'webotapp',
            'status' => 'active',
        ]);

        $company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Webotapp Mobiles & Electronics',
            'phone' => '+91 98201 54321',
        ]);

        $smartphones = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
        ]);

        $accessories = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Accessories',
            'slug' => 'accessories',
            'is_active' => true,
        ]);

        $apple = Brand::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Apple',
            'slug' => 'apple',
            'is_active' => true,
        ]);

        $this->phone = Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $smartphones->id,
            'brand_id' => $apple->id,
            'name' => 'Apple iPhone 15 Pro',
            'sku' => 'IPH15P',
            'type' => 'serialized',
            'mrp' => 134900,
            'selling_price' => 129900,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->accessory = Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $accessories->id,
            'brand_id' => $apple->id,
            'name' => 'Apple 20W USB-C Power Adapter',
            'sku' => 'APL20W',
            'type' => 'standard',
            'mrp' => 1900,
            'selling_price' => 1900,
            'is_active' => true,
        ]);

        $branch = \App\Models\Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $company->id,
            'name' => 'Andheri Store',
            'code' => 'AND',
            'is_active' => true,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $this->phone->id,
            'quantity' => 3,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $this->accessory->id,
            'quantity' => 10,
        ]);
    }

    public function test_storefront_homepage_and_product_detail_render_real_products(): void
    {
        $this->get('/shop')
            ->assertOk()
            ->assertSee('Webotapp Mobiles &amp; Electronics', false)
            ->assertSee('Apple iPhone 15 Pro');

        $this->get('/shop/' . $this->phone->id)
            ->assertOk()
            ->assertSee('Apple iPhone 15 Pro')
            ->assertSee('baseStock: 3');
    }

    public function test_search_suggestions_returns_matching_real_products(): void
    {
        $this->getJson('/shop/search-suggestions?q=iPhone')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Apple iPhone 15 Pro']);
    }

    public function test_cart_wishlist_checkout_and_reviews_flow(): void
    {
        $this->post('/shop/wishlist/toggle', ['product_id' => $this->phone->id])
            ->assertRedirect();

        $this->get('/shop/wishlist')
            ->assertOk()
            ->assertSee('Apple iPhone 15 Pro');

        $this->post('/shop/cart/add', [
            'product_id' => $this->phone->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->get('/shop/cart')
            ->assertOk()
            ->assertSee('Apple iPhone 15 Pro');

        $this->post('/shop/checkout', [
            'customer_name' => 'Amit Verma',
            'customer_phone' => '9820154321',
            'address' => '12 MG Road',
            'city' => 'Mumbai',
            'pincode' => '400053',
            'payment_method' => 'upi',
        ])->assertRedirect('/shop/orders');

        $this->get('/shop/orders')
            ->assertOk()
            ->assertSee('Amit Verma')
            ->assertSee('Apple iPhone 15 Pro');

        $this->post('/shop/' . $this->phone->id . '/reviews', [
            'reviewer_name' => 'Amit Verma',
            'rating' => 5,
            'title' => 'Genuine phone',
            'comment' => 'Fast delivery and sealed box.',
        ])->assertRedirect();

        $this->get('/shop/' . $this->phone->id)
            ->assertOk()
            ->assertSee('Genuine phone')
            ->assertSee('1 customer review');
    }

    public function test_used_phones_sell_online_repair_booking_and_tracking(): void
    {
        $branchId = \App\Models\Branch::firstOrFail()->id;

        \App\Models\UsedDevice::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branchId,
            'brand' => 'Apple',
            'model' => 'iPhone 13 128GB',
            'imei1' => '356999000111222',
            'grading' => 'A_flawless',
            'purchase_cost' => 28000,
            'expected_selling_price' => 35999,
            'status' => 'in_stock',
            'notes' => '90-day store warranty, 89% battery health',
        ]);

        $this->get('/shop')
            ->assertOk()
            ->assertSee('Shop Mobiles')
            ->assertSee('Sell Old Phone')
            ->assertSee('Book Mobile Repair Online')
            ->assertDontSee('Staff Portal')
            ->assertDontSee('Staff / Admin Portal');

        $this->get('/shop/used-phones')
            ->assertOk()
            ->assertSee('iPhone 13')
            ->assertSee('35,999');

        $this->get('/shop/sell')->assertOk();

        $this->post('/shop/sell', [
            'customer_name' => 'Rohan Sharma',
            'customer_phone' => '9876543210',
            'branch_id' => $branchId,
            'old_brand' => 'Apple',
            'old_model' => 'iPhone 14',
            'old_storage' => '128GB',
            'condition_screen' => 'Flawless',
            'condition_battery' => 'Healthy',
            'condition_body' => 'Like New',
            'functional_status' => 'Fully Functional',
        ])->assertRedirect('/shop/sell');

        $this->assertDatabaseHas('exchange_transactions', [
            'old_brand' => 'Apple',
            'old_model' => 'iPhone 14',
            'status' => 'pending',
        ]);

        $this->get('/shop/repair')->assertOk();

        $this->post('/shop/repair', [
            'customer_name' => 'Priya Nair',
            'customer_phone' => '9811122233',
            'branch_id' => $branchId,
            'brand' => 'Samsung',
            'model' => 'Galaxy S23',
            'issue_type' => 'Screen / Glass Replacement',
            'reported_problem' => 'Cracked OLED display',
            'service_mode' => 'walk_in_30min',
            'warranty_status' => 'out_of_warranty',
        ])->assertRedirect();

        $job = \App\Models\RepairJob::where('model', 'Galaxy S23')->firstOrFail();

        $this->get('/shop/repair/track?job_number=' . $job->job_number)
            ->assertOk()
            ->assertSee($job->job_number)
            ->assertSee('Galaxy S23');
    }

    public function test_admin_can_upload_original_product_image_from_local_storage(): void
    {
        $admin = \App\Models\User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Super Admin',
            'email' => 'sa@padhicellpoint.com',
            'password' => bcrypt('secret123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('moto.png', $pngBytes);

        $this->actingAs($admin)
            ->post('/products', [
                'name' => 'Motorola Edge 50 Pro',
                'type' => 'serialized',
                'category_id' => $this->phone->category_id,
                'brand_id' => $this->phone->brand_id,
                'purchase_price' => 25000,
                'selling_price' => 29999,
                'mrp' => 31999,
                'gst_rate' => 18.00,
                'image' => $file,
            ])
            ->assertRedirect('/products');

        $uploaded = Product::where('name', 'Motorola Edge 50 Pro')->firstOrFail();
        $this->assertNotNull($uploaded->image_path);
        $this->assertStringStartsWith('data:image/', $uploaded->image_path);

        $this->get('/shop/' . $uploaded->id)
            ->assertOk()
            ->assertSee(route('shop.image', $uploaded->id), false);

        $this->get(route('shop.image', $uploaded->id))
            ->assertOk()
            ->assertHeader('Cache-Control', 'immutable, max-age=2592000, public');
    }
}
