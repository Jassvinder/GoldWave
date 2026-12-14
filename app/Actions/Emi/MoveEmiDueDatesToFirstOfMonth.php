<?php

namespace App\Actions\Emi;

use App\Models\EmiInstallment;
use App\Models\Member;
use App\Services\WalletLedgerService;
use Illuminate\Support\Facades\DB;

/**
 * T-254 (DOMAIN_LOGIC.md §5 point 7) — one-time move of every existing EMI to the new rule, run by the deploy that
 * brings it: each installment's due date becomes the 1st of its own month, and every unpaid one gets the status the new
 * rule gives it today. Only the date of a paid or cancelled EMI changes. An EMI that was overdue under the old rule but
 * whose month has not ended goes back to `due`, so earnings held for it are released. Idempotent: a second run changes
 * nothing.
 */
class MoveEmiDueDatesToFirstOfMonth
{
    private const UNPAID = ['upcoming', 'due', 'overdue'];

    public function __construct(private readonly WalletLedgerService $wallet) {}

    /** @return array{moved: int, status_changed: int, released: float} */
    public function __invoke(): array
    {
        $today = now()->startOfDay();
        $moved = 0;
        $statusChanged = 0;
        $hadOverdue = [];

        DB::transaction(function () use ($today, &$moved, &$statusChanged, &$hadOverdue): void {
            EmiInstallment::query()->with('emiSchedule:id,member_id')->lazyById(500)
                ->each(function (EmiInstallment $installment) use ($today, &$moved, &$statusChanged, &$hadOverdue): void {
                    $first = EmiInstallment::dueDateFor($installment->due_date, 0);
                    $changes = [];

                    if (! $installment->due_date->isSameDay($first)) {
                        $changes['due_date'] = $first->toDateString();
                        $moved++;
                    }

                    if (in_array($installment->status, self::UNPAID, true)) {
                        if ($installment->status === 'overdue' && $installment->emiSchedule !== null) {
                            $hadOverdue[$installment->emiSchedule->member_id] = true;
                        }

                        $status = EmiInstallment::unpaidStatusOn($first, $today);

                        if ($status !== $installment->status) {
                            $changes['status'] = $status;
                            $statusChanged++;
                        }
                    }

                    if ($changes !== []) {
                        EmiInstallment::whereKey($installment->id)->update($changes);
                    }
                });
        });

        // T-182 — a member whose overdue EMI is now `due` again gets the earnings held for it.
        $released = 0.0;

        foreach (Member::whereKey(array_keys($hadOverdue))->get() as $member) {
            $released += $this->wallet->releaseHeldEarnings($member);
        }

        return ['moved' => $moved, 'status_changed' => $statusChanged, 'released' => round($released, 2)];
    }
}
