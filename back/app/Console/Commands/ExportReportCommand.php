<?php

namespace App\Console\Commands;

use App\Models\Participation;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;

/**
 * Exports operational reports as CSV to the private disk.
 *
 * Reports contain decrypted personal data, so they are written to
 * storage/app/private (never to the database or a public disk).
 */
class ExportReportCommand extends Command
{
    private const REPORTS = ['users', 'participations', 'pending', 'redemptions'];

    protected $signature = 'app:export-report
        {report : One of: users, participations, pending, redemptions}
        {--with-trashed : Include deactivated users}';

    protected $description = 'Export a CSV report with decrypted user data to the private disk';

    public function handle(): int
    {
        $report = (string) $this->argument('report');

        if (! in_array($report, self::REPORTS, true)) {
            $this->error('Invalid report. Use one of: '.implode(', ', self::REPORTS));

            return self::INVALID;
        }

        [$header, $rows] = match ($report) {
            'users' => $this->users(),
            'participations' => $this->participations(),
            'pending' => $this->pending(),
            'redemptions' => $this->redemptions(),
        };

        $path = sprintf('reports/%s-%s.csv', $report, now()->format('Ymd-His'));
        $count = $this->write($path, $header, $rows);

        $this->info("{$count} row(s) written to ".Storage::disk('local')->path($path));

        return self::SUCCESS;
    }

    /**
     * @return array{0: list<string>, 1: LazyCollection<int, array<int, mixed>>}
     */
    private function users(): array
    {
        $rows = User::query()
            ->when($this->option('with-trashed'), fn ($q) => $q->withTrashed())
            ->lazyById(500)
            ->map(fn (User $u) => [
                $u->id, $u->name, $u->cpf, $u->email,
                $this->bool($u->info_user['notify'] ?? null), $u->created_at, $u->deleted_at,
            ]);

        return [['id', 'name', 'cpf', 'email', 'notify', 'created_at', 'deleted_at'], $rows];
    }

    /**
     * @return array{0: list<string>, 1: LazyCollection<int, array<int, mixed>>}
     */
    private function participations(): array
    {
        $rows = Participation::query()
            ->with([
                'user' => fn ($q) => $q->when($this->option('with-trashed'), fn ($q) => $q->withTrashed()),
                'redemption.product',
            ])
            ->lazyById(500)
            ->filter(fn (Participation $p) => $p->user !== null)
            ->map(fn (Participation $p) => [
                $p->id, $p->user->name, $p->user->cpf, $p->user->email,
                $p->credit, $p->trash_weight, $this->bool($p->over_700), $this->bool($p->redeemed_credit),
                $p->redemption?->product?->name, $p->created_at, $p->user->deleted_at,
            ]);

        return [['participation_id', 'name', 'cpf', 'email', 'credit', 'trash_weight', 'over_700', 'redeemed', 'product', 'created_at', 'user_deleted_at'], $rows];
    }

    /**
     * @return array{0: list<string>, 1: LazyCollection<int, array<int, mixed>>}
     */
    private function pending(): array
    {
        $rows = Participation::query()
            ->eligibleForRedemption()
            ->with('user')
            ->lazyById(500)
            ->map(fn (Participation $p) => [
                $p->fk_user_id, $p->id, $p->user->name, $p->user->cpf, $p->user->email,
                $p->credit, $p->trash_weight, $p->created_at,
            ]);

        return [['user_id', 'participation_id', 'name', 'cpf', 'email', 'credit', 'trash_weight', 'created_at'], $rows];
    }

    /**
     * @return array{0: list<string>, 1: LazyCollection<int, array<int, mixed>>}
     */
    private function redemptions(): array
    {
        $rows = Redemption::query()
            ->with(['user' => fn ($q) => $q->withTrashed(), 'product', 'participation'])
            ->lazyById(500)
            ->map(fn (Redemption $r) => [
                $r->id, $r->user?->name, $r->user?->cpf, $r->user?->email,
                $r->product?->name, $r->qtd, $r->participation?->credit, $r->participation?->trash_weight, $r->created_at,
            ]);

        return [['redemption_id', 'name', 'cpf', 'email', 'product', 'quantity', 'credit', 'trash_weight', 'created_at'], $rows];
    }

    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, mixed>>  $rows
     */
    private function write(string $path, array $header, iterable $rows): int
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('reports');

        $file = $disk->path($path);
        touch($file);
        chmod($file, 0600);

        $handle = fopen($file, 'w');
        fputcsv($handle, $header);

        $count = 0;

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($value) => $this->sanitize($value), $row));
            $count++;
        }

        fclose($handle);

        return $count;
    }

    private function bool(?bool $value): ?string
    {
        return $value === null ? null : ($value ? '1' : '0');
    }

    /**
     * Prevents CSV/formula injection when the file is opened in a spreadsheet.
     */
    private function sanitize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
