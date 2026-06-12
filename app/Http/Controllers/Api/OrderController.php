<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'design_public_id' => ['required', 'uuid', 'exists:designs,public_id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s]{8,15}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:255'],
            'shoe_size' => ['required', 'string', 'max:10'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $design = Design::where('public_id', $validated['design_public_id'])->firstOrFail();
        $design->update(['status' => 'confirmed']);

        $order = Order::create([
            'design_id' => $design->id,
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'city' => $validated['city'],
            'address' => $validated['address'],
            'shoe_size' => $validated['shoe_size'],
            'quantity' => $validated['quantity'],
            'total_millimes' => Order::UNIT_PRICE_MILLIMES * $validated['quantity'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'order' => [
                'reference' => $order->reference,
                'total_tnd' => $order->totalTnd(),
                'status' => $order->status,
            ],
        ], 201);
    }

    public function show(string $reference): JsonResponse
    {
        $order = Order::with('design')->where('reference', $reference)->firstOrFail();

        return response()->json([
            'order' => [
                'reference' => $order->reference,
                'customer_name' => $order->customer_name,
                'city' => $order->city,
                'shoe_size' => $order->shoe_size,
                'quantity' => $order->quantity,
                'total_tnd' => $order->totalTnd(),
                'status' => $order->status,
                'preview_url' => $order->design?->previewUrl(),
                'created_at' => $order->created_at->toIso8601String(),
            ],
        ]);
    }
}
