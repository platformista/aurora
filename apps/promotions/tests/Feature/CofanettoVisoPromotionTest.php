<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CofanettoVisoPromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_viso_products_get_twenty_percent_off(): void
    {
        $this->postJson('/api/quote', ['lines' => [
            ['sku' => 'VIS-001', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 990],
            ['sku' => 'VIS-002', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 2490],
            ['sku' => 'VIS-003', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 1990],
        ]])
            ->assertOk()
            ->assertJsonPath('subtotal_cents', 5470)
            ->assertJsonCount(1, 'discounts')
            ->assertJsonPath('discounts.0.code', 'COFANETTO-VISO')
            ->assertJsonPath('discounts.0.label', '20% su 3 o più prodotti Viso')
            ->assertJsonPath('discounts.0.amount_cents', 1094)
            ->assertJsonPath('discount_cents', 1094)
            ->assertJsonPath('total_cents', 4376);
    }

    public function test_quantity_on_a_single_line_counts_towards_the_minimum(): void
    {
        $this->postJson('/api/quote', ['lines' => [
            ['sku' => 'VIS-005', 'category' => 'Viso', 'qty' => 3, 'unit_price_cents' => 1650],
        ]])
            ->assertOk()
            ->assertJsonPath('subtotal_cents', 4950)
            ->assertJsonCount(1, 'discounts')
            ->assertJsonPath('discounts.0.code', 'COFANETTO-VISO')
            ->assertJsonPath('discounts.0.amount_cents', 990)
            ->assertJsonPath('total_cents', 3960);
    }

    public function test_two_viso_products_get_no_discount(): void
    {
        $this->postJson('/api/quote', ['lines' => [
            ['sku' => 'VIS-002', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 2490],
            ['sku' => 'VIS-003', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 1990],
        ]])
            ->assertOk()
            ->assertJsonPath('subtotal_cents', 4480)
            ->assertJsonCount(0, 'discounts')
            ->assertJsonPath('total_cents', 4480);
    }

    public function test_it_combines_with_the_threshold_discount(): void
    {
        $this->postJson('/api/quote', ['lines' => [
            ['sku' => 'VIS-002', 'category' => 'Viso', 'qty' => 3, 'unit_price_cents' => 2490],
            ['sku' => 'VIS-003', 'category' => 'Viso', 'qty' => 1, 'unit_price_cents' => 1990],
        ]])
            ->assertOk()
            ->assertJsonPath('subtotal_cents', 9460)
            ->assertJsonCount(2, 'discounts')
            ->assertJsonPath('discounts.0.code', 'COFANETTO-VISO')
            ->assertJsonPath('discounts.0.amount_cents', 1892)
            ->assertJsonPath('discounts.1.code', 'SOGLIA-80')
            ->assertJsonPath('discounts.1.amount_cents', 756)
            ->assertJsonPath('discount_cents', 2648)
            ->assertJsonPath('total_cents', 6812)
            ->assertJsonCount(0, 'gifts');
    }
}
