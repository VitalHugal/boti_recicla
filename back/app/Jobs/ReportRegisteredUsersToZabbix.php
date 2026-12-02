<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Pushes the registered-users counter to Zabbix. Runs on the queue so a
 * slow or unavailable monitoring server never blocks a registration.
 */
class ReportRegisteredUsersToZabbix implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 60;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(): void
    {
        $config = config('botirecicla.zabbix');

        if (! $config['enabled']) {
            return;
        }

        if (empty($config['server']) || empty($config['host'])) {
            Log::warning('Zabbix is enabled but ZABBIX_SERVER/ZABBIX_HOST are not configured.');

            return;
        }

        $result = Process::timeout(15)->run([
            $config['binary'],
            '-z', $config['server'],
            '-p', (string) $config['port'],
            '-s', $config['host'],
            '-k', $config['key'],
            '-o', (string) User::query()->count(),
        ]);

        if ($result->failed()) {
            throw new RuntimeException('zabbix_sender failed: '.trim($result->errorOutput() ?: $result->output()));
        }
    }
}
