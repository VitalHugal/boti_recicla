<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CpfHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyEncryptionMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY_KEY = 'legacy-test-key';

    private function legacyEncrypt(string $message): string
    {
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($message, 'aes-256-cbc', self::LEGACY_KEY, OPENSSL_RAW_DATA, $iv);

        return base64_encode(bin2hex($iv).':'.bin2hex($cipher));
    }

    public function test_reencrypts_legacy_rows_and_is_idempotent(): void
    {
        config(['botirecicla.legacy_encryption_key' => self::LEGACY_KEY]);

        $id = DB::table('users')->insertGetId([
            'info_user' => $this->legacyEncrypt(json_encode(['name' => 'JOSE', 'email' => 'j@x.com', 'cpf' => '52998224725', 'notify' => 1])),
            'cpf_hash' => hash('sha256', '52998224725'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $current = User::factory()->create();

        $this->artisan('app:migrate-legacy-encryption')->assertSuccessful();

        $user = User::findOrFail($id);
        $this->assertSame('JOSE', $user->name);
        $this->assertSame('52998224725', $user->cpf);
        $this->assertSame(app(CpfHasher::class)->hash('52998224725'), $user->cpf_hash);
        $this->assertSame($current->name, $current->fresh()->name);

        $this->artisan('app:migrate-legacy-encryption')->assertSuccessful();
    }

    public function test_fails_cleanly_without_legacy_key(): void
    {
        config(['botirecicla.legacy_encryption_key' => null]);

        $this->artisan('app:migrate-legacy-encryption')
            ->expectsOutputToContain('LEGACY_ENCRYPTION_KEY is not configured')
            ->assertFailed();
    }
}
