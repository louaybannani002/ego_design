<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin_token' => 'secret-test-token']);
    }

    private function makeOrder(): Order
    {
        $design = Design::create(['config' => []]);

        return Order::create([
            'design_id' => $design->id,
            'customer_name' => 'Test Customer',
            'phone' => '20123456',
            'city' => 'Sfax',
            'address' => 'Rue 1',
            'shoe_size' => '43',
            'quantity' => 1,
            'total_millimes' => Order::UNIT_PRICE_MILLIMES,
        ]);
    }

    public function test_admin_endpoints_require_a_valid_token(): void
    {
        $this->getJson('/api/admin/orders')->assertUnauthorized();
        $this->getJson('/api/admin/orders', ['X-Admin-Token' => 'wrong'])->assertUnauthorized();
    }

    public function test_admin_can_list_orders(): void
    {
        $order = $this->makeOrder();

        $this->getJson('/api/admin/orders', ['X-Admin-Token' => 'secret-test-token'])
            ->assertOk()
            ->assertJsonPath('data.0.reference', $order->reference)
            ->assertJsonPath('data.0.customer_name', 'Test Customer');
    }

    public function test_admin_can_update_order_status(): void
    {
        $order = $this->makeOrder();

        $this->patchJson("/api/admin/orders/{$order->reference}/status", ['status' => 'shipped'], [
            'X-Admin-Token' => 'secret-test-token',
        ])->assertOk()->assertJsonPath('status', 'shipped');

        $this->assertSame('shipped', $order->fresh()->status);

        $this->patchJson("/api/admin/orders/{$order->reference}/status", ['status' => 'nonsense'], [
            'X-Admin-Token' => 'secret-test-token',
        ])->assertUnprocessable();
    }

    public function test_admin_endpoints_reject_when_no_token_configured(): void
    {
        config(['app.admin_token' => null]);

        $this->getJson('/api/admin/orders', ['X-Admin-Token' => ''])->assertUnauthorized();
    }
}
