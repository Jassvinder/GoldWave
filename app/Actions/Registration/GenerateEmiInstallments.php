<?php

namespace App\Actions\Registration;

use App\Models\EmiInstallment;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DOMAIN_LOGIC.md §5 item 7 — generates every `emi_installments` row for a
 * member's EMI membership. T-254: each installment is due on the 1st of its
 * month (installment 1 = the activation month, then one month per
 * installment; `EmiInstallment::dueDateFor()`). Idempotent: a schedule
 * that already has installments is a no-op, so a retried activation call
 * never duplicates the schedule.
 *
 * **Installment #1 = the registration payment (RESOLVED 13-09-2026, user
 * confirmation):** the amount that funded registration/activation for an EMI
 * plan is exactly one installment's amount (`RegisterMember`), so it counts
 * as installment #1 rather than a separate charge — that row is created
 * already `status = paid`, linked to `$registrationPayment`. The member is
 * never asked to pay installment #1 a second time.
 *
 * Called by ActivateMembershipOnPaymentConfirmed right after activation, for
 * EMI plans only — this is the "full emi_installments schedule generation"
 * T-003's ActivateMembershipOnPaymentConfirmed explicitly stopped short of
 * (see that class's docblock).
 */
class GenerateEmiInstallments
{
    public function __invoke(Member $member, Payment $registrationPayment): void
    {
        DB::transaction(function () use ($member, $registrationPayment) {
            $schedule = $member->emiSchedule()->lockForUpdate()->first();

            if (! $schedule) {
                return;
            }

            if ($schedule->installments()->exists()) {
                return;
            }

            $activationDate = Carbon::parse($member->activated_at ?? now());
            $today = now()->startOfDay();

            $rows = [];

            for ($installmentNo = 1; $installmentNo <= $schedule->total_installments; $installmentNo++) {
                $dueDate = EmiInstallment::dueDateFor($activationDate, $installmentNo - 1);
                $isFirstInstallment = $installmentNo === 1;

                $rows[] = [
                    'emi_schedule_id' => $schedule->id,
                    'installment_no' => $installmentNo,
                    'due_date' => $dueDate->toDateString(),
                    'amount' => $schedule->installment_amount,
                    'status' => $isFirstInstallment
                        ? 'paid'
                        : EmiInstallment::unpaidStatusOn($dueDate, $today),
                    'payment_id' => $isFirstInstallment ? $registrationPayment->id : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            EmiInstallment::insert($rows);
        });
    }
}
