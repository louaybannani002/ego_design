<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function orders(Request $request): JsonResponse
    {
        $orders = Order::with('design')
            ->latest()
            ->paginate(25)
            ->through(fn (Order $order) => [
                'reference' => $order->reference,
                'customer_name' => $order->customer_name,
                'phone' => $order->phone,
                'city' => $order->city,
                'address' => $order->address,
                'shoe_size' => $order->shoe_size,
                'quantity' => $order->quantity,
                'total_tnd' => $order->totalTnd(),
                'status' => $order->status,
                'notes' => $order->notes,
                'preview_url' => $order->design?->previewUrl(),
                'artwork_url' => $order->design?->artworkUrl(),
                'created_at' => $order->created_at->toIso8601String(),
            ]);

        return response()->json($orders);
    }

    public function updateOrderStatus(Request $request, string $reference): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_production,shipped,delivered,cancelled'],
        ]);

        $order = Order::where('reference', $reference)->firstOrFail();
        $order->update(['status' => $validated['status']]);

        return response()->json(['reference' => $order->reference, 'status' => $order->status]);
    }
}
