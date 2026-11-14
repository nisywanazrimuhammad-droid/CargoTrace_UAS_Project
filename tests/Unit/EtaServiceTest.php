<?php

namespace Tests\Unit;

use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    protected EtaService $etaService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->etaService = new EtaService();
    }

    public function test_calculate_delay_hours_returns_zero_when_on_time(): void
    {
        $expected = Carbon::now()->addDays(5);
        $estimated = Carbon::now()->addDays(4); // Early

        $delay = $this->etaService->calculateDelayHours($expected, $estimated);
        $this->assertEquals(0.0, $delay);
    }

    public function test_calculate_delay_hours_when_estimated_exceeds_expected(): void
    {
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-21 00:00:00'); // Exactly 12 hours later

        $delay = $this->etaService->calculateDelayHours($expected, $estimated);
        $this->assertEquals(12.0, $delay);
    }

    public function test_determine_delay_severity(): void
    {
        // 0 hours -> null (not delayed)
        $this->assertNull($this->etaService->determineSeverity(0));

        // 4 hours -> LOW (0-6 hours)
        $this->assertEquals('LOW', $this->etaService->determineSeverity(4.0));

        // 18 hours -> MEDIUM (>6-24 hours)
        $this->assertEquals('MEDIUM', $this->etaService->determineSeverity(18.0));

        // 36 hours -> HIGH (>24 hours)
        $this->assertEquals('HIGH', $this->etaService->determineSeverity(36.0));
    }

    public function test_get_threshold_by_scenario(): void
    {
        // Group A: 12h
        $this->assertEquals(12.0, $this->etaService->getThreshold('GROUP_A'));

        // Group B: 18h
        $this->assertEquals(18.0, $this->etaService->getThreshold('GROUP_B'));

        // Group C: 24h
        $this->assertEquals(24.0, $this->etaService->getThreshold('GROUP_C'));
    }
}
