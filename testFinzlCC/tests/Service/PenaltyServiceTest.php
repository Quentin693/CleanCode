<?php

namespace App\Tests\Service;

use App\Service\PenaltyService;
use PHPUnit\Framework\TestCase;

class PenaltyServiceTest extends TestCase
{
    private PenaltyService $penaltyService;

    protected function setUp(): void
    {
        $this->penaltyService = new PenaltyService();
    }

    public function testCalculatePenaltyNoDays(): void
    {
        $penalty = $this->penaltyService->calculatePenalty(0);
        $this->assertSame(0.0, $penalty);
    }

    public function testCalculatePenaltyNegativeDays(): void
    {
        $penalty = $this->penaltyService->calculatePenalty(-5);
        $this->assertSame(0.0, $penalty);
    }

    public function testCalculatePenaltyOneDayOverdue(): void
    {
        $penalty = $this->penaltyService->calculatePenalty(1);
        $this->assertSame(0.50, $penalty);
    }

    public function testCalculatePenaltyMultipleDays(): void
    {
        $penalty = $this->penaltyService->calculatePenalty(10);
        $this->assertSame(5.0, $penalty);
    }

    public function testCalculatePenaltyMaxCap(): void
    {
        $penalty = $this->penaltyService->calculatePenalty(100);
        $this->assertSame(20.0, $penalty); // Max penalty is capped at 20€
    }

    public function testGetPenaltyPerDay(): void
    {
        $this->assertSame(0.50, $this->penaltyService->getPenaltyPerDay());
    }

    public function testGetMaxPenalty(): void
    {
        $this->assertSame(20.0, $this->penaltyService->getMaxPenalty());
    }
}

