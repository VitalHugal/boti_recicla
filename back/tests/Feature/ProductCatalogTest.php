<?php

namespace Tests\Feature;

use App\Models\Participation;
use App\Models\Product;
use App\Models\Redemption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Product::query()->delete();
    }

    public function test_lists_products_with_available_quantity_in_constant_queries(): void
    {
        $products = Product::factory()->count(5)->create(['qtd' => 3]);
        $participation = Participation::factory()->completed()->create();
        Redemption::create([
            'fk_user_id' => $participation->fk_user_id,
            'fk_product_id' => $products[0]->id,
            'fk_participation_id' => $participation->id,
            'qtd' => 1,
        ]);

        DB::enableQueryLog();

        $response = $this->withToken('testing-partner-token')->getJson('/api/get-all-products')->assertOk();

        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame(2, collect($response->json('data'))->firstWhere('id', $products[0]->id)['quantity']);
    }

    public function test_filters_by_credits_and_hides_out_of_stock(): void
    {
        $affordable = Product::factory()->create(['credit' => 200, 'qtd' => 1]);
        Product::factory()->create(['credit' => 200, 'qtd' => 0]);
        Product::factory()->create(['credit' => 900, 'qtd' => 5]);

        $this->withToken('testing-partner-token')->getJson('/api/get-all-products?credits=300')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $affordable->id);
    }
}
