<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reliability: TC-04 and TC-05 of section 5.1.2 — report reflects the latest saved data. */
class InventoryReportReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private StockMovement $stockIn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());

        $this->stockIn = StockMovement::where('batch_number', 'GDN-002')->where('movement_type', 'Stock In')->first();
    }

    private function addRecord(int $days): ExpiryRecord
    {
        return ExpiryRecord::create([
            'movement_id' => $this->stockIn->movement_id,
            'expiry_date' => now()->addDays($days)->toDateString(),
        ]);
    }

    private function stockIn(int $quantity): void
    {
        $this->postJson('/stock-movements', [
            'product_id' => $this->stockIn->product_id,
            'batch_number' => 'GDN-002',
            'movement_type' => 'Stock In',
            'quantity' => $quantity,
            'movement_date' => now()->toDateString(),
        ])->assertOk();
    }

    public function test_report_shows_updated_expiry_date_and_status_after_edit(): void
    {
        $record = $this->addRecord(15);
        $this->get(route('reports.index', ['report' => 'expiry']))->assertSeeInOrder(['GDN-002', 'Normal']);

        $this->put(route('expiry.update', $record), ['expiry_date' => now()->addDays(5)->toDateString()])
            ->assertRedirect(route('expiry.index'));

        $this->get(route('reports.index', ['report' => 'expiry']))->assertSeeInOrder(['GDN-002', 'Expiring Soon']);
    }

    public function test_report_shows_updated_quantity_after_a_stock_movement(): void
    {
        $this->addRecord(15);

        $this->stockIn(770);

        $this->get(route('reports.index', ['report' => 'current_stock']))->assertSee('777');
        $this->get(route('reports.index', ['report' => 'expiry']))->assertSee('777');
    }

    public function test_report_has_no_stale_cache_after_a_record_is_added(): void
    {
        $this->get(route('reports.index'))->assertDontSee('GDN-002');

        $this->post(route('expiry.store'), [
            'product_id' => $this->stockIn->product_id,
            'batch_number' => 'GDN-002',
            'expiry_date' => now()->addDays(15)->toDateString(),
        ])->assertRedirect(route('expiry.index'));

        $this->get(route('reports.index'))->assertSee('GDN-002');
    }
}
