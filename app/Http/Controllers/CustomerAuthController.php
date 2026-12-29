<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ExchangeTransaction;
use App\Models\OnlineOrder;
use App\Models\RepairJob;
use App\Models\Sale;
use App\Services\AnalyticsService;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly StorefrontCatalogService $catalog,
        private readonly AnalyticsService $analytics,
    ) {
    }

    public function showLogin()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('shop.account');
        }

        $meta = $this->catalog->cachedMeta();
        if (!$meta) {
            return redirect()->route('shop.index');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);

        return view('storefront.auth.login', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'waPhone'));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ]);

        $meta = $this->catalog->cachedMeta();
        $tenantId = $meta['tenant']->id ?? 1;
        $identifier = trim($data['login']);
        $digits = preg_replace('/[^0-9]/', '', $identifier);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $customer = Customer::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($identifier, $digits, $last10) {
                $q->where('email', $identifier)
                    ->orWhere('phone', $identifier);
                if ($digits !== '') {
                    $q->orWhere('phone', $digits);
                }
                if ($last10 !== '' && strlen($last10) >= 8) {
                    $q->orWhere('phone', 'like', '%' . $last10);
                }
            })
            ->whereNotNull('password')
            ->first();

        if (!$customer || !Hash::check($data['password'], $customer->password)) {
            return back()
                ->withErrors(['login' => 'Invalid mobile/email or password. New here? Create your account below.'])
                ->onlyInput('login');
        }

        Auth::guard('customer')->login($customer, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('shop.account'))
            ->with('success', "Welcome back, {$customer->name}! Your orders & repair history are synced.");
    }

    public function showRegister()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('shop.account');
        }

        $meta = $this->catalog->cachedMeta();
        if (!$meta) {
            return redirect()->route('shop.index');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);

        return view('storefront.auth.register', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'waPhone'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
            'address' => ['nullable', 'string', 'max:300'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
        ]);

        $meta = $this->catalog->cachedMeta();
        $tenantId = $meta['tenant']->id ?? 1;
        $phone = trim($data['phone']);
        $digits = preg_replace('/[^0-9]/', '', $phone);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $existing = Customer::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($phone, $digits, $last10, $data) {
                $q->where('phone', $phone);
                if ($digits !== '') {
                    $q->orWhere('phone', $digits);
                }
                if ($last10 !== '' && strlen($last10) >= 8) {
                    $q->orWhere('phone', 'like', '%' . $last10);
                }
                if (!empty($data['email'])) {
                    $q->orWhere('email', $data['email']);
                }
            })
            ->first();

        if ($existing && !empty($existing->password)) {
            return back()
                ->withErrors(['phone' => 'An account with this mobile number or email already exists. Please Sign In.'])
                ->withInput();
        }

        if ($existing) {
            $existing->update([
                'name' => $data['name'],
                'email' => !empty($data['email']) ? $data['email'] : $existing->email,
                'password' => $data['password'],
                'address' => !empty($data['address']) ? $data['address'] : $existing->address,
                'city' => !empty($data['city']) ? $data['city'] : $existing->city,
                'pincode' => !empty($data['pincode']) ? $data['pincode'] : $existing->pincode,
            ]);
            $customer = $existing;
        } else {
            $customer = Customer::withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenantId,
                'name' => $data['name'],
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'customer_type' => 'retail',
            ]);
        }

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        $this->analytics->track($tenantId, 'sign_up', $request, ['customer_id' => $customer->id]);

        return redirect()->route('shop.account')
            ->with('success', "Account created! Welcome to Padhi Cell Point, {$customer->name}.")
            ->with('track_event', ['name' => 'sign_up', 'params' => ['method' => 'mobile']]);
    }

    public function account()
    {
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('shop.login')->with('error', 'Please sign in to view your saved orders, repairs & profile.');
        }

        $meta = $this->catalog->cachedMeta();
        if (!$meta) {
            return redirect()->route('shop.index');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $onlineOrders = OnlineOrder::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', $customer->phone);
            })
            ->with('sale')
            ->latest('id')
            ->get();

        $repairJobs = RepairJob::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->with('branch')
            ->latest('id')
            ->get();

        $sellRequests = ExchangeTransaction::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->latest('id')
            ->get();

        $storeInvoices = Sale::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->latest('id')
            ->get();

        return view('storefront.account', compact(
            'tenant',
            'company',
            'categories',
            'cartSummary',
            'wishlistIds',
            'waPhone',
            'catalog',
            'customer',
            'onlineOrders',
            'repairJobs',
            'sellRequests',
            'storeInvoices'
        ));
    }

    public function updateProfile(Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('shop.login');
        }

        $customer = Auth::guard('customer')->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:300'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
        ]);

        $customer->update($data);

        return back()->with('success', 'Your profile & delivery address have been saved.');
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->forget('storefront_orders');
        $request->session()->regenerateToken();

        return redirect()->route('shop.index')->with('success', 'You have signed out cleanly. Log back in anytime to see your saved orders & history.');
    }
}
