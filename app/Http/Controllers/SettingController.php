<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SettingController extends Controller
{
    public function company()
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);
        $company = Company::where('tenant_id', $tenantId)->first();
        return view('settings.company', compact('company'));
    }

    public function updateCompany(Request $request)
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);
        $company = Company::where('tenant_id', $tenantId)->first();

        $validated = $request->validate([
            'name' => 'required|string',
            'legal_name' => 'nullable|string',
            'gstin' => 'nullable|string|max:15',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'state_code' => 'nullable|string|max:2',
            'pincode' => 'nullable|string|max:10',
            'invoice_prefix' => 'required|string|max:10',
            'ga4_measurement_id' => 'nullable|string|max:40',
        ]);

        $company->update($validated);
        StorefrontCatalogService::bustCache();
        return back()->with('success', 'Company details updated successfully.');
    }

    public function branches()
    {
        $branches = Branch::withCount(['users', 'stockBalances', 'sales'])->orderByDesc('is_main')->orderBy('id')->get();
        return view('settings.branches', compact('branches'));
    }

    public function storeBranch(Request $request)
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);
        $company = Company::where('tenant_id', $tenantId)->first();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:20',
            'phone' => 'nullable|string|max:25',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'state_code' => 'nullable|string|max:2',
            'pincode' => 'nullable|string|max:10',
        ]);

        $hasExisting = Branch::where('tenant_id', $tenantId)->exists();

        $validated['tenant_id'] = $tenantId;
        $validated['company_id'] = $company?->id;
        $validated['state'] = $validated['state'] ?? ($company?->state ?? 'Odisha');
        $validated['state_code'] = $validated['state_code'] ?? ($company?->state_code ?? '21');
        $validated['is_main'] = !$hasExisting;
        $validated['is_active'] = true;

        $branch = Branch::create($validated);
        session(['active_branch_id' => $branch->id]);

        Cache::forget("admin:branches:{$tenantId}");
        StorefrontCatalogService::bustAdminBranches((int) $tenantId);

        return back()->with('success', "Branch '{$branch->name}' added successfully.");
    }

    public function setMainBranch(int $id)
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);
        $branch = Branch::where('tenant_id', $tenantId)->findOrFail($id);

        Branch::where('tenant_id', $tenantId)->update(['is_main' => false]);
        $branch->update(['is_main' => true, 'is_active' => true]);
        session(['active_branch_id' => $branch->id]);

        Cache::forget("admin:branches:{$tenantId}");
        StorefrontCatalogService::bustAdminBranches((int) $tenantId);

        return back()->with('success', "'{$branch->name}' is now the Head Office / Main Branch.");
    }

    public function destroyBranch(int $id)
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);
        $branch = Branch::where('tenant_id', $tenantId)->findOrFail($id);
        $name = $branch->name;

        User::where('branch_id', $branch->id)->update(['branch_id' => null]);
        $branch->delete();

        $nextBranch = Branch::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_main')->first();
        if ($nextBranch) {
            if (!$nextBranch->is_main) {
                $nextBranch->update(['is_main' => true]);
            }
            session(['active_branch_id' => $nextBranch->id]);
        } else {
            session()->forget('active_branch_id');
        }

        Cache::forget("admin:branches:{$tenantId}");
        StorefrontCatalogService::bustAdminBranches((int) $tenantId);

        return back()->with('success', "Branch '{$name}' removed cleanly.");
    }

    public function users()
    {
        $users = User::with('branch')->get();
        $branches = Branch::where('is_active', true)->get();

        return view('settings.users', compact('users', 'branches'));
    }

    public function storeUser(Request $request)
    {
        $tenantId = session('active_tenant_id', auth()->user()->tenant_id);

        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string',
            'role' => 'required|in:store_manager,cashier,sales_executive,inventory_manager,accountant,repair_technician',
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'required|string|min:6',
        ]);

        $validated['tenant_id'] = $tenantId;
        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = true;

        User::create($validated);
        return back()->with('success', 'Team member added successfully.');
    }
}
