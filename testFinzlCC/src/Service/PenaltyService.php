<?php

namespace App\Service;

class PenaltyService
{
    private const PENALTY_PER_DAY = 0.50; // 0.50€ per day
    private const MAX_PENALTY = 20.00; // Maximum penalty of 20€

    /**
     * Calculate penalty for overdue books
     * 
     * @param int $daysOverdue Number of days the book is overdue
     * @return float The calculated penalty amount
     */
    public function calculatePenalty(int $daysOverdue): float
    {
        if ($daysOverdue <= 0) {
            return 0.0;
        }

        $penalty = $daysOverdue * self::PENALTY_PER_DAY;

        // Cap the penalty at maximum amount
        return min($penalty, self::MAX_PENALTY);
    }

    public function getPenaltyPerDay(): float
    {
        return self::PENALTY_PER_DAY;
    }

    public function getMaxPenalty(): float
    {
        return self::MAX_PENALTY;
    }
}

