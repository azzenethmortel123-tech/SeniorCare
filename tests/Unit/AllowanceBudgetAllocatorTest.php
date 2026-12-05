<?php

namespace Tests\Unit;

use App\Services\AllowanceBudgetAllocator;
use InvalidArgumentException;
use Tests\TestCase;

class AllowanceBudgetAllocatorTest extends TestCase
{
    public function test_budget_is_split_equally_and_cent_remainder_is_reported(): void
    {
        $allocation = app(AllowanceBudgetAllocator::class)->split('100.00', 3);

        $this->assertSame('33.33', $allocation['amount']);
        $this->assertSame('99.99', $allocation['allocated_total']);
        $this->assertSame('0.01', $allocation['unallocated_remainder']);
    }

    public function test_budget_cannot_be_allocated_without_recipients(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AllowanceBudgetAllocator::class)->split('100.00', 0);
    }

    public function test_fixed_monthly_stipend_is_not_divided_across_recipients(): void
    {
        $allocation = app(AllowanceBudgetAllocator::class)
            ->fixedMonthlyStipend('6000.00', '1000.00', 2, 3);

        $this->assertSame('2000.00', $allocation['amount']);
        $this->assertSame('6000.00', $allocation['allocated_total']);
        $this->assertSame('0.00', $allocation['unallocated_remainder']);
    }

    public function test_fixed_monthly_stipend_must_balance_exactly(): void
    {
        // Quarterly: 3 months x ₱1,000 = ₱3,000 each; 3 seniors need exactly ₱9,000.
        $this->assertSame('3000.00', app(AllowanceBudgetAllocator::class)->fixedMonthlyStipend('9000.00', '1000.00', 3, 3)['amount']);

        try {
            app(AllowanceBudgetAllocator::class)->fixedMonthlyStipend('10000.00', '1000.00', 3, 3);
            $this->fail('A total with money left over must be refused.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('over by ₱1,000.00', $exception->getMessage());
        }
    }

    public function test_fixed_monthly_stipend_rejects_insufficient_funding(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AllowanceBudgetAllocator::class)
            ->fixedMonthlyStipend('5999.99', '1000.00', 2, 3);
    }

    public function test_fixed_monthly_stipend_cannot_fall_below_statutory_minimum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AllowanceBudgetAllocator::class)
            ->fixedMonthlyStipend('10000.00', '500.00', 1, 1);
    }
}
