<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->role !== 'super_admin' || !$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('shop.index')->with('error', 'Access restricted to Super Admin only.');
            }

            $tenantId = session('active_tenant_id')
                ?: $user->tenant_id
                ?: Tenant::where('status', 'active')->value('id')
                ?: Tenant::value('id');

            if ($tenantId) {
                session(['active_tenant_id' => $tenantId]);

                if (!session()->has('active_branch_id')) {
                    $branchId = $user->branch_id;
                    if (!$branchId) {
                        $mainBranch = Branch::withoutGlobalScope('tenant')
                            ->where('tenant_id', $tenantId)
                            ->orderByDesc('is_main')
                            ->first();
                        $branchId = $mainBranch?->id;
                    }
                    if ($branchId) {
                        session(['active_branch_id' => $branchId]);
                    }
                }
            }
        }

        return $next($request);
    }
}
