<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeDesign(): Design
    {
        return Design::create(['config' => ['scale' => 0.6]]);
    }

    private function validPayload(Design $design): array
    {
        return [
            'design_public_id' => $design->public_id,
            'customer_name' => 'Louay Bannani',
            'phone' => '20123456',
            'city' => 'Tunis',
            'address' => '12 Avenue Habib Bourguiba',
            'shoe_size' => '42',
            'quantity' => 2,
        ];
    }

    public function test_an_order_can_be_placed_for_a_design(): void
    {
        $design = $this->makeDesign();

        $response = $this->postJson('/api/orders', $this->validPayload($design));

        $response->assertCreated()
            ->assertJsonPath('order.total_tnd', 378)
            ->assertJsonPath('order.status', 'pending');

        $this->assertSame('confirmed', $design->fresh()->status);
        $order = Order::first();
        $this->assertSame(2 * Order::UNIT_PRICE_MILLIMES, $order->total_millimes);
        $this->assertStringStartsWith('EGO-', $order->reference);
    }

    public function test_order_validation_rejects_bad_input(): void
    {
        $design = $this->makeDesign();

        $this->postJson('/api/orders', array_merge($this->validPayload($design), [
            'phone' => 'abc',
            'quantity' => 9,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['phone', 'quantity']);

        $this->postJson('/api/orders', array_merge($this->validPayload($design), [
            'design_public_id' => '00000000-0000-0000-0000-000000000000',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['design_public_id']);
    }

    public function test_an_order_can_be_fetched_by_reference(): void
    {
        $design = $this->makeDesign();
        $this->postJson('/api/orders', $this->validPayload($design))->assertCreated();
        $reference = Order::first()->reference;

        $this->getJson("/api/orders/{$reference}")
            ->assertOk()
            ->assertJsonPath('order.customer_name', 'Louay Bannani')
            ->assertJsonPath('order.total_tnd', 378);
    }
}
