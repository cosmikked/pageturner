<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderExportService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,processing,shipped,completed,cancelled',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'customer_id' => 'nullable|integer|exists:users,id',
        ]);

        $orders = Order::query()
            ->with('customer')
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['customer_id'] ?? null, fn ($query, $customerId) => $query->where('customer_id', $customerId))
            ->when($validated['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $customers = User::query()->where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email']);
        $recentOrderExportLogs = ExportLog::query()
            ->where('export_type', OrderExportService::ADMIN_ORDER_EXPORT)
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.orders.index', [
            'orders' => $orders,
            'customers' => $customers,
            'recentOrderExportLogs' => $recentOrderExportLogs,
            'exportableColumns' => OrderExportService::ADMIN_ORDER_COLUMNS,
            'validated' => $validated,
        ]);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,completed,cancelled', 
        ]); 

        $order->update($validated);

        return redirect()->back()->with('success', 'Order status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->back()->with('success', 'Order deleted successfully');
    }
}
