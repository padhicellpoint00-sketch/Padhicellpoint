<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\ExchangeTransaction;
use App\Models\Expense;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\RepairJob;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Services\AnalyticsService;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = (int) (session('active_tenant_id')
            ?: auth()->user()->tenant_id
            ?: Tenant::value('id')
            ?: 1);
        $branchId = session('active_branch_id', auth()->user()->branch_id);

        $today = now()->toDateString();

        // 1. Core Financial & Sales Metrics
        $salesQuery = Sale::query();
        $purchasesQuery = Purchase::query();
        $expensesQuery = Expense::query();

        if ($branchId) {
            $salesQuery->where('branch_id', $branchId);
            $purchasesQuery->where('branch_id', $branchId);
            $expensesQuery->where('branch_id', $branchId);
        }

        $todaySales = (clone $salesQuery)->whereDate('sale_date', $today)->sum('grand_total');
        $todayPurchases = (clone $purchasesQuery)->whereDate('invoice_date', $today)->sum('grand_total');
        $todayExpenses = (clone $expensesQuery)->whereDate('expense_date', $today)->sum('amount');
        
        $totalRevenue = (clone $salesQuery)->sum('grand_total');
        $totalCostOfGoodsSold = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.tenant_id', $tenantId)
            ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
            ->sum(DB::raw('sale_items.cost_price * sale_items.quantity'));

        $grossProfit = max(0, $totalRevenue - $totalCostOfGoodsSold);
        $totalExpensesAll = (clone $expensesQuery)->sum('amount');
        $netProfitEstimate = $grossProfit - $totalExpensesAll;

        $customerReceivables = Customer::sum('current_balance');
        $supplierPayables = Supplier::sum('current_balance');

        // 2. Inventory Metrics
        $stockBalances = StockBalance::with('product')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->get();

        $inventoryValuation = $stockBalances->sum(function ($sb) {
            return ($sb->product ? $sb->product->purchase_price : 0) * $sb->quantity;
        });

        $totalActiveProducts = Product::where('is_active', true)->count();
        $smartphonesInStock = (int) $stockBalances
            ->filter(fn ($sb) => $sb->product && $sb->product->type === 'serialized')
            ->sum('quantity');
        $accessoriesInStock = (int) $stockBalances
            ->filter(fn ($sb) => $sb->product && $sb->product->type === 'standard')
            ->sum('quantity');

        // 4. Alerts (computed from pre-fetched stock balances without extra queries)
        $stockQtyByProduct = $stockBalances->groupBy('product_id')->map->sum('quantity');
        $lowStockProducts = Product::with(['category', 'brand'])
            ->where('is_active', true)
            ->where('type', '!=', 'service')
            ->get()
            ->map(function ($p) use ($stockQtyByProduct) {
                $p->branch_stock = (int) ($stockQtyByProduct[$p->id] ?? 0);
                return $p;
            })
            ->filter(fn ($p) => $p->branch_stock <= $p->min_stock)
            ->take(6)
            ->values();

        $pendingRepairsCount = RepairJob::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('status', ['received', 'under_inspection', 'parts_required', 'under_repair', 'testing'])
            ->count();

        $pendingOnlineOrdersCount = OnlineOrder::where('status', 'pending')->count();
        $pendingSellRequestsCount = ExchangeTransaction::where('status', 'pending')->count();

        $expiringWarrantiesCount = $totalActiveProducts;

        // 5. Chart Data: Daily Sales for past 7 days (single batched query)
        $startDate = now()->subDays(6)->toDateString();
        $recent7DaysSales = (clone $salesQuery)
            ->whereDate('sale_date', '>=', $startDate)
            ->get(['sale_date', 'grand_total'])
            ->groupBy(fn ($s) => \Carbon\Carbon::parse($s->sale_date)->toDateString())
            ->map(fn ($group) => (float) $group->sum('grand_total'));

        $dailySales = ['labels' => [], 'data' => []];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dailySales['labels'][] = now()->subDays($i)->format('d M');
            $dailySales['data'][] = (float) ($recent7DaysSales[$date] ?? 0);
        }

        // Brand-wise sales distribution
        $brandSales = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->where('sales.tenant_id', $tenantId)
            ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
            ->select(DB::raw("COALESCE(brands.name, 'Generic') as brand_name"), DB::raw('SUM(sale_items.total_amount) as total'))
            ->groupBy('brands.name')
            ->pluck('total', 'brand_name')
            ->toArray();

        // Payment method distribution
        $paymentMethods = DB::table('sale_payments')
            ->where('tenant_id', $tenantId)
            ->select('payment_method', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        // Recent Sales
        $recentSales = (clone $salesQuery)->with(['customer', 'items.product'])->latest()->take(5)->get();

        // Available branches for switcher (scalar-only cache to avoid Eloquent unserialize errors)
        $branches = StorefrontCatalogService::cachedAdminBranches($tenantId);
        $currentBranch = $branchId ? $branches->firstWhere('id', (int) $branchId) : null;
        $analyticsSummary = app(AnalyticsService::class)->summary($tenantId);

        return view('dashboard.index', compact(
            'todaySales',
            'todayPurchases',
            'todayExpenses',
            'totalRevenue',
            'grossProfit',
            'netProfitEstimate',
            'customerReceivables',
            'supplierPayables',
            'inventoryValuation',
            'totalActiveProducts',
            'smartphonesInStock',
            'accessoriesInStock',
            'lowStockProducts',
            'pendingRepairsCount',
            'pendingOnlineOrdersCount',
            'pendingSellRequestsCount',
            'totalActiveProducts',
            'expiringWarrantiesCount',
            'dailySales',
            'brandSales',
            'paymentMethods',
            'recentSales',
            'branches',
            'currentBranch',
            'analyticsSummary'
        ));
    }
}
