<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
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
        $orders = Order::where('customer_id', Auth::user()->id)->latest()->get();
        return view('customer.orders.index', compact('orders'));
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
        // dd($order);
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

        if($request->expectsJson()) {
            return response()->json($order, 200);
        }
        return redirect()->back()->with('success', 'Order cancelled by customer. This action cannot be undone.');
    }
}
