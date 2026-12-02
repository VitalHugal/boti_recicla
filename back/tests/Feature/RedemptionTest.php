<?php

namespace Tests\Feature;

use App\Models\Participation;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedemptionTest extends TestCase
{
    use RefreshDatabase;

    private function redeem(int $userId, int $productId)
    {
        return $this->withToken('testing-partner-token')
            ->postJson('/api/redeem', ['id_user' => $userId, 'id_product' => $productId]);
    }

    public function test_redeems_product_and_consumes_stock(): void
    {
        $participation = Participation::factory()->completed(credits: 500)->create();
        $product = Product::factory()->create(['credit' => 400, 'qtd' => 1]);

        $this->redeem($participation->fk_user_id, $product->id)->assertCreated();

        $this->assertTrue($participation->fresh()->redeemed_credit);
        $this->assertSame(0, $product->fresh()->availableQuantity());
    }

    public function test_cannot_redeem_twice(): void
    {
        $participation = Participation::factory()->completed(credits: 5000)->create();
        $product = Product::factory()->create(['credit' => 100, 'qtd' => 10]);

        $this->redeem($participation->fk_user_id, $product->id)->assertCreated();
        $this->redeem($participation->fk_user_id, $product->id)->assertConflict();

        $this->assertSame(1, Redemption::count());
    }

    public function test_rejects_product_more_expensive_than_available_credits(): void
    {
        $participation = Participation::factory()->completed(credits: 300)->create();
        $product = Product::factory()->create(['credit' => 25600]);

        $this->redeem($participation->fk_user_id, $product->id)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Créditos insuficientes para este produto.');

        $this->assertNull($participation->fresh()->redeemed_credit);
    }

    public function test_out_of_stock_does_not_consume_participation(): void
    {
        $product = Product::factory()->create(['credit' => 100, 'qtd' => 1]);
        $first = Participation::factory()->completed()->create();
        $second = Participation::factory()->completed()->create();

        $this->redeem($first->fk_user_id, $product->id)->assertCreated();
        $this->redeem($second->fk_user_id, $product->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Produto indisponível.');

        $this->assertNull($second->fresh()->redeemed_credit);
    }

    public function test_requires_minimum_weight(): void
    {
        $participation = Participation::factory()->completed(weight: 500)->create();
        $product = Product::factory()->create(['credit' => 1]);

        $this->redeem($participation->fk_user_id, $product->id)->assertNotFound();
    }

    public function test_validates_input(): void
    {
        $this->redeem(999, 999)->assertUnprocessable()->assertJsonValidationErrors(['id_user', 'id_product']);
    }

    public function test_lists_pending_credits_and_filters_by_name(): void
    {
        Participation::factory()->completed()->for(User::factory()->named('João Pereira'))->create();
        Participation::factory()->completed()->for(User::factory()->named('Carla Souza'))->create();
        Participation::factory()->completed(weight: 100)->create();
        Participation::factory()->completed()->create()->user->delete();

        $this->withToken('testing-partner-token')->getJson('/api/check-credits')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken('testing-partner-token')->getJson('/api/check-credits?name=joao')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'JOÃO PEREIRA');

        $this->withToken('testing-partner-token')->getJson('/api/check-credits?name=inexistente')
            ->assertNotFound();
    }
}
