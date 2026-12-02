<?php

namespace Tests\Feature;

use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_pending_report_to_private_disk_without_touching_schema(): void
    {
        Storage::fake('local');
        Participation::factory()->completed()->for(User::factory()->named('=cmd|calc'))->create();

        $this->artisan('app:export-report', ['report' => 'pending'])->assertSuccessful();

        $files = Storage::disk('local')->files('reports');
        $this->assertCount(1, $files);

        $csv = Storage::disk('local')->get($files[0]);
        $this->assertStringContainsString("'=CMD|CALC", $csv);
        $this->assertFalse(Schema::hasTable('participation_pendings'));
        $this->assertSame('0600', substr(sprintf('%o', fileperms(Storage::disk('local')->path($files[0]))), -4));
    }

    public function test_rejects_unknown_report(): void
    {
        $this->artisan('app:export-report', ['report' => 'nope'])->assertFailed();
    }
}
