<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reliability: TC-04 and TC-05 of section 5.1.2 — report reflects the latest saved data. */
class InventoryReportReliabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    private function editViaRoute(ExpiryRecord $record, array $overrides): void
    {
        $this->put(route('expiry.update', $record), array_merge([
            'product_id' => $record->product_id,
            'batch_number' => $record->batch_number,
            'quantity' => $record->quantity,
            'expiry_date' => $record->expiry_date->toDateString(),
        ], $overrides))->assertRedirect(route('expiry.index'));
    }

    public function test_report_shows_updated_expiry_date_and_status_after_edit(): void
    {
        $record = ExpiryRecord::first();

        $this->editViaRoute($record, ['batch_number' => 'RELY-TC04', 'expiry_date' => now()->addDays(15)->toDateString()]);
        $this->get(route('reports.index', ['report' => 'expiry']))->assertSeeInOrder(['RELY-TC04', 'Normal']);

        $this->editViaRoute($record->fresh(), ['batch_number' => 'RELY-TC04', 'expiry_date' => now()->addDays(5)->toDateString()]);
        $this->get(route('reports.index', ['report' => 'expiry']))->assertSeeInOrder(['RELY-TC04', 'Expiring Soon']);
    }

    public function test_report_shows_updated_quantity_after_edit(): void
    {
        $record = ExpiryRecord::first();

        $this->editViaRoute($record, ['batch_number' => 'RELY-TC05', 'quantity' => 777]);

        $this->get(route('reports.index', ['report' => 'current_stock']))->assertSee('777');
    }

    public function test_report_has_no_stale_cache_across_edits(): void
    {
        $record = ExpiryRecord::first();

        $this->get(route('reports.index'))->assertDontSee('RELY-STALE-CHECK');

        $this->editViaRoute($record, ['batch_number' => 'RELY-STALE-CHECK']);

        $this->get(route('reports.index'))->assertSee('RELY-STALE-CHECK');
    }
}
