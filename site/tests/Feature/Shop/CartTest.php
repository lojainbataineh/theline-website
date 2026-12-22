<?php

namespace Tests\Feature\Shop;

use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_plain_item_is_added_at_its_database_price(): void
    {
        $product = Product::factory()->create(['price' => 2.5]);

        $this->postJson('/cart/lines', ['product_id' => $product->id, 'qty' => 2, 'price' => 0.01])
            ->assertCreated()
            ->assertJson(['count' => 2, 'subtotal' => 5.0, 'qty' => [$product->id => 2], 'plain' => [$product->id => 2]]);
    }

    public function test_option_prices_are_added_to_each_unit(): void
    {
        $product = Product::factory()->create(['price' => 3.0]);
        $milk = OptionGroup::factory()->for($product)->create();
        $oat = OptionValue::factory()->for($milk, 'group')->create(['price' => 0.5]);
        $extras = OptionGroup::factory()->for($product)->multiple()->create();
        $caramel = OptionValue::factory()->for($extras, 'group')->create(['price' => 0.25]);
        $hazelnut = OptionValue::factory()->for($extras, 'group')->create(['price' => 0.25]);

        $this->postJson('/cart/lines', ['product_id' => $product->id, 'qty' => 2, 'values' => [$oat->id, $caramel->id, $hazelnut->id]])
            ->assertCreated()
            ->assertJson(['count' => 2, 'subtotal' => 8.0, 'plain' => []]);
    }

    public function test_a_required_option_must_be_chosen(): void
    {
        $product = Product::factory()->create();
        $group = OptionGroup::factory()->for($product)->required()->create();
        OptionValue::factory()->for($group, 'group')->create();

        $this->postJson('/cart/lines', ['product_id' => $product->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options.'.$group->id);
    }

    public function test_a_single_choice_group_takes_one_value(): void
    {
        $product = Product::factory()->create();
        $group = OptionGroup::factory()->for($product)->create();
        [$a, $b] = OptionValue::factory()->count(2)->for($group, 'group')->create();

        $this->postJson('/cart/lines', ['product_id' => $product->id, 'values' => [$a->id, $b->id]])->assertUnprocessable();
    }

    public function test_values_of_another_product_are_refused(): void
    {
        $product = Product::factory()->create();
        $foreign = OptionValue::factory()->create();

        $this->postJson('/cart/lines', ['product_id' => $product->id, 'values' => [$foreign->id]])->assertUnprocessable();
    }

    public function test_identical_lines_merge_and_different_notes_do_not(): void
    {
        $product = Product::factory()->create(['price' => 2.0]);

        $this->postJson('/cart/lines', ['product_id' => $product->id]);
        $this->postJson('/cart/lines', ['product_id' => $product->id]);
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'note' => 'Less sugar']);

        $this->assertCount(2, session('cart.lines'));
        $this->getJson('/cart')->assertJson(['count' => 3, 'subtotal' => 6.0, 'plain' => [$product->id => 2]]);
    }

    public function test_a_note_longer_than_250_characters_is_refused(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/cart/lines', ['product_id' => $product->id, 'note' => str_repeat('a', 251)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('note');
    }

    public function test_unavailable_products_cannot_be_added_but_available_unlisted_ones_can(): void
    {
        $this->postJson('/cart/lines', ['product_id' => Product::factory()->unavailable()->create()->id])->assertUnprocessable();
        $this->postJson('/cart/lines', ['product_id' => Product::factory()->unlisted()->create()->id])->assertCreated();

        $this->getJson('/cart')->assertJson(['count' => 1]);
    }

    public function test_the_stock_counter_caps_the_quantity(): void
    {
        $product = Product::factory()->create(['price' => 3.5, 'stock_qty' => 1]);

        $this->postJson('/cart/lines', ['product_id' => $product->id])->assertCreated();
        $this->postJson('/cart/lines', ['product_id' => $product->id])
            ->assertUnprocessable()
            ->assertJsonFragment([__('shop.max_reached')]);
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'note' => 'Hot'])->assertUnprocessable();

        $key = array_key_first(session('cart.lines'));
        $this->patchJson("/cart/lines/{$key}", ['qty' => 2])->assertUnprocessable();
        $this->getJson('/cart')->assertJson(['count' => 1, 'subtotal' => 3.5]);
    }

    public function test_quantities_change_and_lines_are_removed(): void
    {
        $product = Product::factory()->create(['price' => 1.5]);
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'qty' => 3]);
        $key = array_key_first(session('cart.lines'));

        $this->patchJson("/cart/lines/{$key}", ['qty' => 5])->assertOk()->assertJson(['count' => 5, 'subtotal' => 7.5]);
        $this->postJson("/cart/products/{$product->id}/decrement")->assertOk()->assertJson(['count' => 4, 'subtotal' => 6.0]);
        $this->patchJson("/cart/lines/{$key}", ['qty' => 100])->assertUnprocessable();
        $this->deleteJson("/cart/lines/{$key}")->assertOk()->assertJson(['count' => 0, 'subtotal' => 0]);
    }

    public function test_the_card_minus_lowers_the_plain_line_only(): void
    {
        $product = Product::factory()->create(['price' => 2.0]);
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'note' => 'Extra hot']);

        $this->postJson("/cart/products/{$product->id}/decrement")->assertOk()->assertJson(['count' => 1]);
    }

    public function test_the_subtotal_follows_a_price_change(): void
    {
        $product = Product::factory()->create(['price' => 2.0]);
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'qty' => 2]);

        $product->update(['price' => 2.5]);
        $this->startNewRequest();

        $this->getJson('/cart')->assertJson(['subtotal' => 5.0]);
    }

    public function test_a_line_drops_out_when_its_product_becomes_unavailable(): void
    {
        $product = Product::factory()->create();
        $this->postJson('/cart/lines', ['product_id' => $product->id]);

        $product->update(['available' => false]);
        $this->startNewRequest();

        $this->getJson('/cart')->assertJson(['count' => 0]);
    }

    /**
     * A real request gets a fresh scoped cart; the test client keeps the container between calls.
     */
    private function startNewRequest(): void
    {
        $this->app->forgetScopedInstances();
    }
}
