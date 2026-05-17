<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $validated = request()->validate([
            'status' => 'nullable|in:pending,processing,shipped,completed,cancelled',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $orders = Order::query()
            ->where('customer_id', Auth::user()->id)
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->get();

        $recentOrderHistoryExports = ExportLog::query()
            ->where('user_id', Auth::id())
            ->where('export_type', OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT)
            ->latest()
            ->limit(5)
            ->get();

        return view('customer.orders.index', [
            'orders' => $orders,
            'validated' => $validated,
            'recentOrderHistoryExports' => $recentOrderHistoryExports,
            'historyExportColumns' => OrderExportService::CUSTOMER_HISTORY_COLUMNS,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $cart = session()->get('cart', []);

        $subTotal = 0;
        foreach($cart as $item) {
            $subTotal += $item['price'] * $item['quantity'];
        }
        
        $shippingFee = 150;
        $total = $subTotal + $shippingFee;

        $name = Auth::user()->name;
        $email = Auth::user()->email;
        return view('catalog.checkout.index', compact('cart', 'subTotal', 'shippingFee', 'total', 'name', 'email'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'street' => 'required|string|max:255',
            'baranggay' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'postal_code' => 'required|string|max:255',
        ]);

        
        $customerId = Auth::user()->id;
        $status = 'pending';
        $referenceNumber = 'ORD-' . date('YmdHis') . '-' . rand(1000, 9999);
        $shippingFee = 150;

        // get order items 
        $orderItems = session()->get('cart', []);
        if (empty($orderItems)) {
            return redirect()->back()->with('error', 'Your cart is empty.');
        }

        $subTotal = array_sum(array_map(fn($item) => $item['price'] * $item['quantity'], $orderItems));
        $total = $subTotal + $shippingFee;

        $validated['customer_id'] = $customerId;
        $validated['status'] = $status;
        $validated['total_amount'] = $total;
        $validated['reference_number'] = $referenceNumber;
        $validated['item_count'] = array_sum(array_map(fn($item) => $item['quantity'], $orderItems));
        // dd($validated['item_count']);
        // dd($validated);
        try {
            DB::beginTransaction();
            $order = Order::create($validated);
            // dd($order);
            $orderId = $order->id;

            foreach($orderItems as $orderItem) {
                OrderItem::create([
                    'order_id' => $orderId,
                    'book_id' => $orderItem['id'],
                    'quantity' => $orderItem['quantity'],
                    'unit_price' => $orderItem['price'],
                ]);
            }

            DB::commit();
            session()->forget('cart');
            return redirect(route('checkout.success', $order));
        } catch (\Throwable $e){
            DB::rollBack();
            dd($e);
            return redirect()->back()->with('error', 'Unable to place order.' . $e);
        }
    }

    public function success(Order $order) {
        return view('catalog.checkout.success', compact('order'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('orderItems');
        
        return view('customer.orders.show', compact('order'));
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:cancelled', 
        ]); 

        $order->update($validated);
        return redirect()->back()->with('success', 'Order cancelled by customer. This action cannot be undone.');
    }
}
