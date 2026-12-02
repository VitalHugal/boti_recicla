<?php

namespace Tests\Feature;

use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public static function totemRoutes(): array
    {
        return [
            ['get', '/api/check-queue'],
            ['get', '/api/check-finish-weight/1'],
            ['post', '/api/confirmation-weighing/1'],
            ['post', '/api/send-results/1'],
            ['post', '/api/finish-interaction/1'],
            ['post', '/api/finish-all/1'],
        ];
    }

    public static function partnerRoutes(): array
    {
        return [
            ['get', '/api/check-credits'],
            ['post', '/api/redeem'],
            ['get', '/api/get-all-products'],
        ];
    }

    #[DataProvider('totemRoutes')]
    #[DataProvider('partnerRoutes')]
    public function test_machine_routes_reject_missing_or_wrong_token(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();
        $this->withToken('wrong')->json($method, $uri)->assertUnauthorized();
    }

    #[DataProvider('totemRoutes')]
    public function test_user_token_cannot_reach_totem_routes(string $method, string $uri): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->json($method, $uri)->assertUnauthorized();
    }

    public function test_partner_token_cannot_reach_totem_routes(): void
    {
        $this->withToken('testing-partner-token')->getJson('/api/check-queue')->assertUnauthorized();
    }

    public function test_routes_fail_closed_when_token_is_not_configured(): void
    {
        config(['botirecicla.tokens.totem' => null]);

        $this->withToken('')->getJson('/api/check-queue')->assertUnauthorized();
    }

    public function test_user_cannot_act_on_another_users_participation(): void
    {
        $victim = Participation::factory()->confirmed()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/finish-weighing/{$victim->fk_user_id}", ['finished_weighing' => 1])->assertForbidden();
        $this->getJson("/api/check-results/{$victim->fk_user_id}")->assertForbidden();

        $this->assertNull($victim->fresh()->finished_weighing);
    }

    public function test_mobile_routes_require_authentication(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/start-weighing/{$user->id}", ['started_weighing' => 1])->assertUnauthorized();
    }
}
