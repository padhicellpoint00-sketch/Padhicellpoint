<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StorefrontCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaunchChecklistTest extends TestCase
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
            'email' => 'padhicellpoint00@gmail.com',
            'invoice_prefix' => 'PCP',
            'ga4_measurement_id' => 'G-PADHICELL1',
        ]);

        $branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Padhi Main Showroom',
            'code' => 'PCP-01',
            'phone' => '+91 98273 75875',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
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
            'name' => 'Apple',
            'slug' => 'apple',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 16 Pro Max',
            'sku' => 'IP16PM',
            'type' => 'serialized',
            'purchase_price' => 125000,
            'selling_price' => 139900,
            'mrp' => 144900,
            'gst_rate' => 18,
            'is_active' => true,
        ]);

        StockBalance::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
        ]);

        StorefrontCatalogService::bustCache();
    }

    public function test_seo_sitemap_robots_meta_og_legal_404_security_and_analytics(): void
    {
        // #01 Sitemap & robots.txt
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('shop.index'), false)
            ->assertSee(route('shop.show', $this->product->id), false)
            ->assertSee(route('privacy.policy'), false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /dashboard')
            ->assertSee('Sitemap: ' . url('/sitemap.xml'));

        // #02, #03, #06, #07, #09, #10, #11, #17, #18 across public pages
        $publicRoutes = [
            route('shop.index'),
            route('shop.show', $this->product->id),
            route('shop.used'),
            route('shop.sell'),
            route('shop.repair'),
            route('shop.repair.track'),
            route('privacy.policy'),
            route('terms.show'),
        ];

        $titles = [];
        foreach ($publicRoutes as $url) {
            $resp = $this->get($url);
            $resp->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertSee('<meta name="description"', false)
                ->assertSee('<meta property="og:title"', false)
                ->assertSee('favicon.ico', false)
                ->assertSee('Privacy Policy', false)
                ->assertSee('Cookie consent', false)
                ->assertSee('G-PADHICELL1', false);

            preg_match('/<title>(.*?)<\/title>/s', $resp->getContent(), $m);
            $titles[] = trim($m[1] ?? '');
        }
        $this->assertCount(count($publicRoutes), array_unique($titles), 'Every page must have a unique SEO title.');

        // #05 Custom 404 Page
        $this->get('/does-not-exist-check-404')
            ->assertNotFound()
            ->assertSee("Oops! We couldn't find that page", false)
            ->assertSee('Padhi Cell Point');

        // #12 Anti-Spam blocks bot submissions populating honeypot
        $this->post(route('shop.sell.store'), [
            'website_hp' => 'http://spam-bot.invalid',
            'customer_name' => 'Bot',
            'customer_phone' => '9999999999',
            'old_brand' => 'Apple',
            'old_model' => 'iPhone 15',
            'condition_screen' => 'Flawless',
            'condition_battery' => 'Healthy',
            'condition_body' => 'Like New',
            'functional_status' => 'Fully Functional',
        ])->assertRedirect();

        $this->assertDatabaseCount('exchange_transactions', 0);

        // #14 WebP assets & favicon files exist on disk
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('images/padhi-logo.webp'));
        $this->assertFileExists(public_path('images/featured-desert-dual.webp'));

        // #19 First-party Day-1 traffic & conversion tracking works & renders in Admin Dashboard
        $this->post(route('shop.cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(8, AnalyticsEvent::where('event_name', 'page_view')->count());
        $this->assertEquals(1, AnalyticsEvent::where('event_name', 'add_to_cart')->count());

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Day-1 Live Traffic &amp; Conversions', false);
    }
}
