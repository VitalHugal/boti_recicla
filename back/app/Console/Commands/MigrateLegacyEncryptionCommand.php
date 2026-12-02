<?php

namespace App\Console\Commands;

use App\Support\CpfHasher;
use App\Support\LegacyCipher;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * One-off migration: re-encrypts `users.info_user` from the legacy AES-CBC
 * format to Laravel's authenticated encrypter and replaces the unsalted
 * SHA-256 CPF hash with a keyed HMAC. Idempotent: migrated rows are skipped.
 */
class MigrateLegacyEncryptionCommand extends Command
{
    protected $signature = 'app:migrate-legacy-encryption {--dry-run : Report what would change without writing}';

    protected $description = 'Re-encrypt legacy user data with APP_KEY and rehash CPFs with CPF_HASH_KEY';

    public function handle(CpfHasher $cpfHasher): int
    {
        $legacyKey = (string) config('botirecicla.legacy_encryption_key');

        if ($legacyKey === '') {
            $this->error('LEGACY_ENCRYPTION_KEY is not configured. Set it to the old encryption key and run again.');

            return self::FAILURE;
        }

        $legacy = new LegacyCipher($legacyKey);
        $dryRun = (bool) $this->option('dry-run');
        $migrated = $skipped = $failed = 0;

        DB::table('users')->orderBy('id')->chunkById(500, function ($rows) use ($legacy, $cpfHasher, $dryRun, &$migrated, &$skipped, &$failed) {
            foreach ($rows as $row) {
                if ($this->isCurrentFormat($row->info_user)) {
                    $skipped++;

                    continue;
                }

                $data = json_decode((string) $legacy->decrypt($row->info_user), true);

                if (! is_array($data) || empty($data['cpf'])) {
                    $failed++;
                    $this->warn("User #{$row->id}: unable to decrypt legacy payload.");

                    continue;
                }

                if (! $dryRun) {
                    DB::table('users')->where('id', $row->id)->update([
                        'info_user' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
                        'cpf_hash' => $cpfHasher->hash((string) $data['cpf']),
                    ]);
                }

                $migrated++;
            }
        });

        $this->table(['migrated', 'already migrated', 'failed'], [[$migrated, $skipped, $failed]]);

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function isCurrentFormat(string $payload): bool
    {
        try {
            Crypt::decryptString($payload);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
}
