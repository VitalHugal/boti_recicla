<?php

namespace Tests\Feature;

use App\Jobs\ReportRegisteredUsersToZabbix;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Maria da Silva',
            'email' => 'Maria@Example.com',
            'cpf' => UserFactory::generateCpf(),
            'notify' => 1,
            ...$overrides,
        ];
    }

    public function test_registers_user_with_encrypted_personal_data(): void
    {
        Queue::fake();
        $payload = $this->payload();

        $response = $this->postJson('/api/register', $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['id_user_register', 'token']]);

        $user = User::findOrFail($response->json('data.id_user_register'));

        $this->assertSame('MARIA DA SILVA', $user->name);
        $this->assertSame('maria@example.com', $user->email);
        $this->assertSame($payload['cpf'], $user->cpf);

        $raw = $user->getRawOriginal('info_user');
        $this->assertStringNotContainsString($payload['cpf'], $raw);
        $this->assertStringNotContainsString('MARIA', $raw);
        $this->assertNotSame(hash('sha256', $payload['cpf']), $user->cpf_hash);

        Queue::assertPushed(ReportRegisteredUsersToZabbix::class);
    }

    public function test_issued_token_authenticates_mobile_requests(): void
    {
        $response = $this->postJson('/api/register', $this->payload())->assertCreated();

        $this->withToken($response->json('data.token'))
            ->postJson('/api/start-weighing/'.$response->json('data.id_user_register'), ['started_weighing' => 1])
            ->assertCreated();
    }

    public function test_issued_token_expires_after_24_hours(): void
    {
        $this->freezeSecond();

        $response = $this->postJson('/api/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.expires_at', now()->addDay()->toIso8601String());

        $this->assertTrue(PersonalAccessToken::sole()->expires_at->equalTo(now()->addDay()));

        $userId = $response->json('data.id_user_register');
        $token = $response->json('data.token');

        $this->travel(24)->hours();
        $this->travel(-1)->second();

        $this->assertNotSame(401, $this->withToken($token)->getJson("/api/check-results/{$userId}")->status());

        $this->travel(2)->seconds();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson("/api/check-results/{$userId}")
            ->assertUnauthorized();
    }

    public function test_expired_tokens_are_pruned_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('sanctum:prune-expired --hours=24')
            ->assertSuccessful();
    }

    public function test_rejects_duplicate_cpf(): void
    {
        $cpf = UserFactory::generateCpf();
        $this->postJson('/api/register', $this->payload(['cpf' => $cpf]))->assertCreated();

        $this->postJson('/api/register', $this->payload(['cpf' => $cpf, 'email' => 'other@example.com']))
            ->assertConflict()
            ->assertJsonPath('message', 'CPF já registrado. Por favor, verifique.');
    }

    public function test_rejects_cpf_with_invalid_check_digits(): void
    {
        $this->postJson('/api/register', $this->payload(['cpf' => '12345678900']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cpf');
    }

    public function test_blocks_offensive_names(): void
    {
        $this->postJson('/api/register', $this->payload(['name' => 'Fulano Merda']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nome inválido. Por favor, verifique.');
    }

    public function test_does_not_block_names_that_merely_contain_a_blacklisted_substring(): void
    {
        $this->postJson('/api/register', $this->payload(['name' => 'Ana Cunha']))->assertCreated();
    }
}
