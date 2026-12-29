<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\OnlineOrder;
use App\Services\SaleService;
use App\Services\StorefrontCatalogService;
use Exception;
use Illuminate\Http\Request;

class OnlineOrderController extends Controller
{
    public function __construct(protected SaleService $saleService) {}

    public function index(Request $request)
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        $orders = OnlineOrder::with(['customer', 'branch', 'sale'])
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20);

        $counts = [
            'all' => OnlineOrder::count(),
            'pending' => OnlineOrder::where('status', 'pending')->count(),
            'approved' => OnlineOrder::where('status', 'approved')->count(),
            'completed' => OnlineOrder::where('status', 'completed')->count(),
            'cancelled' => OnlineOrder::where('status', 'cancelled')->count(),
        ];

        $branches = Branch::where('is_active', true)->get();

        return view('orders.index', compact('orders', 'counts', 'branches', 'status', 'search'));
    }

    /**
     * Confirm an online order or approve and generate a GST sale invoice immediately.
     */
    public function approve(Request $request, int $id)
    {
        $order = OnlineOrder::findOrFail($id);
        $action = $request->input('action', 'approve_and_bill');

        if ($action === 'confirm_only') {
            if ($order->status === 'cancelled') {
                return back()->with('error', 'Cancelled order cannot be confirmed.');
            }
            $order->update([
                'status' => 'approved',
                'approved_at' => $order->approved_at ?? now(),
                'admin_notes' => $request->input('admin_notes', $order->admin_notes),
            ]);

            return back()->with('success', "Order {$order->order_number} confirmed for customer.");
        }

        if ($order->sale_id) {
            return redirect()->route('sales.show', $order->sale_id)
                ->with('success', "Order {$order->order_number} is already billed.");
        }

        $tenantId = (int) $order->tenant_id;
        $branchId = (int) ($request->input('branch_id')
            ?: $order->branch_id
            ?: session('active_branch_id', auth()->user()?->branch_id)
            ?: Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('is_active', true)->value('id')
            ?: 1);

        $branch = Branch::withoutGlobalScope('tenant')->find($branchId);

        $customerId = $order->customer_id;
        if (!$customerId) {
            $customer = Customer::withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenantId, 'phone' => $order->customer_phone],
                [
                    'name' => $order->customer_name,
                    'address' => $order->address,
                    'city' => $order->city,
                    'pincode' => $order->pincode,
                    'customer_type' => 'retail',
                ]
            );
            $customerId = $customer->id;
        }

        $saleItems = [];
        foreach (($order->items ?? []) as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $saleItems[] = [
                'product_id' => (int) $item['product_id'],
                'variant_id' => !empty($item['variant_id']) ? (int) $item['variant_id'] : null,
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'discount' => 0,
            ];
        }

        if (empty($saleItems)) {
            return back()->with('error', 'Order has no valid products to bill.');
        }

        $payMethod = $order->payment_method === 'upi' ? 'upi' : 'cash';
        $paidAmount = $order->payment_method === 'cod' ? 0 : (float) $order->subtotal;

        try {
            $sale = $this->saleService->processSale([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'user_id' => auth()->id(),
                'sale_type' => 'online',
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'customer_state' => $branch?->state ?? 'Odisha',
                'customer_state_code' => $branch?->state_code ?? '21',
                'discount_amount' => 0,
                'notes' => "Online Store Order #{$order->order_number} | {$order->address}, {$order->city} - {$order->pincode}",
                'items' => $saleItems,
                'payments' => $paidAmount > 0 ? [[
                    'payment_method' => $payMethod,
                    'amount' => $paidAmount,
                    'reference_no' => $order->order_number,
                ]] : [],
            ]);

            $order->update([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'sale_id' => $sale->id,
                'status' => 'completed',
                'approved_at' => $order->approved_at ?? now(),
                'admin_notes' => $request->input('admin_notes', $order->admin_notes),
            ]);

            StorefrontCatalogService::bustCache();

            return redirect()->route('sales.show', $sale->id)
                ->with('success', "Online Order {$order->order_number} approved and GST Invoice {$sale->invoice_number} generated!");
        } catch (Exception $e) {
            return back()->with('error', 'Approval failed: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, int $id)
    {
        $order = OnlineOrder::findOrFail($id);
        $order->update([
            'status' => 'cancelled',
            'admin_notes' => $request->input('admin_notes', 'Cancelled by Store Admin'),
        ]);

        return back()->with('success', "Order {$order->order_number} cancelled.");
    }
}
