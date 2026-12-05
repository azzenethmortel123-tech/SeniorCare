<?php

namespace App\Services;

use InvalidArgumentException;

class AllowanceBudgetAllocator
{
    public function split(string|float|int $budget, int $recipientCount): array
    {
        if ($recipientCount < 1) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }

        $budgetCents = (int) round((float) $budget * 100);
        if ($budgetCents < 1) {
            throw new InvalidArgumentException('The budget must be at least one cent.');
        }

        $amountCents = intdiv($budgetCents, $recipientCount);
        $remainingCents = $budgetCents - ($amountCents * $recipientCount);

        return [
            'amount' => number_format($amountCents / 100, 2, '.', ''),
            'allocated_total' => number_format(($amountCents * $recipientCount) / 100, 2, '.', ''),
            'unallocated_remainder' => number_format($remainingCents / 100, 2, '.', ''),
        ];
    }

    /** Social Pension: the same amount for every senior; the total must equal seniors x monthly amount x months. */
    public function fixedMonthlyStipend(
        string|float|int $budget,
        string|float|int $monthlyAmount,
        int $months,
        int $recipientCount
    ): array {
        if ($recipientCount < 1) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }
        if ($months < 1) {
            throw new InvalidArgumentException('At least one coverage month is required.');
        }

        $monthlyCents = (int) round((float) $monthlyAmount * 100);
        $minimumCents = (int) config('social_pension.minimum_monthly_stipend') * 100;
        if ($monthlyCents < $minimumCents) {
            throw new InvalidArgumentException('The monthly Social Pension stipend cannot be below the statutory minimum.');
        }

        $perRecipientCents = $monthlyCents * $months;
        $budgetCents = (int) round((float) $budget * 100);
        $requiredCents = $perRecipientCents * $recipientCount;
        // The whole amount must balance: every senior on the list gets the same amount, nothing left over.
        if ($budgetCents !== $requiredCents) {
            $gap = abs($budgetCents - $requiredCents);
            throw new InvalidArgumentException(sprintf(
                'The total amount does not balance. %d senior(s) x ₱%s (₱%s a month for %d month(s)) = ₱%s. The amount entered is %s by ₱%s.',
                $recipientCount,
                number_format($perRecipientCents / 100, 2),
                number_format($monthlyCents / 100, 2),
                $months,
                number_format($requiredCents / 100, 2),
                $budgetCents < $requiredCents ? 'short' : 'over',
                number_format($gap / 100, 2)
            ));
        }

        return [
            'amount' => number_format($perRecipientCents / 100, 2, '.', ''),
            'allocated_total' => number_format($requiredCents / 100, 2, '.', ''),
            'unallocated_remainder' => number_format(($budgetCents - $requiredCents) / 100, 2, '.', ''),
        ];
    }
}
