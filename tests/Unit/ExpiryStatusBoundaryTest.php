<?php

namespace Tests\Unit;

use App\Models\ExpiryRecord;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Functional Correctness: TC-01 to TC-05 boundary values around the 7-day warning period. */
class ExpiryStatusBoundaryTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function statusFor(string $date): string
    {
        return (new ExpiryRecord(['expiry_date' => $date]))->status;
    }

    public function test_more_than_seven_days_away_is_normal(): void
    {
        Carbon::setTestNow('2026-12-01');
        $this->assertEquals('Normal', $this->statusFor('2026-12-16')); // +15
        $this->assertEquals('Normal', $this->statusFor('2026-12-09')); // +8
    }

    public function test_exactly_seven_days_away_is_expiring_soon(): void
    {
        Carbon::setTestNow('2026-12-01');
        $this->assertEquals('Expiring Soon', $this->statusFor('2026-12-08')); // +7
    }

    public function test_expires_today_is_expiring_soon(): void
    {
        Carbon::setTestNow('2026-12-01');
        $this->assertEquals('Expiring Soon', $this->statusFor('2026-12-01')); // 0
    }

    public function test_expired_one_day_ago_is_expired(): void
    {
        Carbon::setTestNow('2026-12-01');
        $this->assertEquals('Expired', $this->statusFor('2026-11-30')); // -1
    }

    public function test_status_recalculates_after_expiry_date_changes(): void
    {
        Carbon::setTestNow('2026-12-01');
        $record = new ExpiryRecord(['expiry_date' => '2026-12-16']); // +15 -> Normal
        $this->assertEquals('Normal', $record->status);

        $record->expiry_date = '2026-12-06'; // +5 -> Expiring Soon
        $this->assertEquals('Expiring Soon', $record->status);
    }
}
