<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Reliability: TC-06 of section 5.1.2, isolating the report query's own failure from the unrelated auth/session layer. */
class InventoryReportFaultHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_shows_friendly_message_when_the_expiry_records_table_is_unavailable(): void
    {
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());

        // Simulate the database failing only for the report's own query, not for login.
        DB::statement('ALTER TABLE expiry_records RENAME TO expiry_records_unavailable');

        $response = $this->get(route('reports.index', ['report' => 'expiry']));

        $response->assertOk();
        $response->assertSee('Report cannot be generated. Please try again later.');
        $response->assertDontSee('QueryException');
        $response->assertDontSee('SQLSTATE');
    }
}
