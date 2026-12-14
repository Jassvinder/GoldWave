<?php

use App\Actions\DummyEntries\GenerateLeaderEmiInstallments;
use App\Actions\Emi\MoveEmiDueDatesToFirstOfMonth;
use App\Jobs\ProcessEmiDueStatuses;
use App\Jobs\SendEmiReminders;
use App\Models\EmiInstallment;
use App\Models\EmiReminderLog;
use App\Models\EmiSchedule;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletLedgerEntry;
use App\Services\WalletLedgerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * T-254 — Docs/TEST.md scenario 55 (DOMAIN_LOGIC.md §5 point 7): every EMI is due on the 1st of its month, stays `due`
 * for the whole month, and is `overdue` from the 1st of the next month. Existing installments move on the deploy.
 */
function edfJoinAndApprove(string $email, string $mobile): Member
{
    test()->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'male',
        'name' => 'Due On First',
        'email' => $email,
        'mobile' => $mobile,
        'membership_plan_id' => MembershipPlan::where('code', 'A')->firstOrFail()->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
    $payment = Payment::where('member_id', $member->id)->where('type', 'registration')->firstOrFail();

    test()->actingAs(User::where('role', 'super_admin')->firstOrFail())
        ->post("/super-admin/cash-payments/{$payment->id}/approve")
        ->assertRedirect();

    return $member->fresh();
}

function edfInstallment(Member $member, int $no): EmiInstallment
{
    return EmiInstallment::where('emi_schedule_id', $member->emiSchedule->id)->where('installment_no', $no)->firstOrFail();
}

/** An active EMI member with a bare schedule and the given (old-rule) installments: [no => [due date, status]]. */
function edfMemberWith(string $customerId, array $installments): Member
{
    $plan = MembershipPlan::where('code', 'A')->firstOrFail();
    $member = Member::create([
        'user_id' => User::factory()->create(['role' => 'member'])->id,
        'customer_id' => $customerId,
        'membership_plan_id' => $plan->id,
        'status' => 'active',
        'activated_at' => now(),
    ]);
    $schedule = EmiSchedule::create([
        'member_id' => $member->id,
        'membership_plan_id' => $plan->id,
        'total_installments' => $plan->installment_count,
        'rate_booking_method' => 'future_rate',
        'installment_amount' => $plan->amount,
        'future_commitment_amount' => (float) $plan->amount * $plan->installment_count,
    ]);

    foreach ($installments as $no => [$dueDate, $status]) {
        EmiInstallment::create([
            'emi_schedule_id' => $schedule->id,
            'installment_no' => $no,
            'due_date' => $dueDate,
            'amount' => $plan->amount,
            'status' => $status,
        ]);
    }

    return $member->fresh();
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 17));
    $this->seed();
    Member::create([
        'user_id' => User::factory()->create(['role' => 'member'])->id,
        'customer_id' => 'GWL900',
        'status' => 'active',
        'activated_at' => now(),
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('activation on 17-12-2026 puts every EMI on the 1st; due all month, overdue from the next 1st', function () {
    $member = edfJoinAndApprove('first@example.test', '9876520001');

    expect(edfInstallment($member, 1)->due_date->toDateString())->toBe('2026-12-01')
        ->and(edfInstallment($member, 1)->status)->toBe('paid')
        ->and(edfInstallment($member, 2)->due_date->toDateString())->toBe('2027-01-01')
        ->and(edfInstallment($member, 2)->status)->toBe('upcoming')
        ->and(edfInstallment($member, 3)->due_date->toDateString())->toBe('2027-02-01')
        ->and(edfInstallment($member, 20)->due_date->toDateString())->toBe('2028-07-01');

    foreach (['2027-01-01' => 'due', '2027-01-31' => 'due', '2027-02-01' => 'overdue'] as $day => $status) {
        Carbon::setTestNow(Carbon::parse($day));
        (new ProcessEmiDueStatuses)->handle();

        expect(edfInstallment($member, 2)->status)->toBe($status)
            ->and($member->fresh()->hasOverdueEmi())->toBe($status === 'overdue');
    }

    // #3's own month has started meanwhile: it is due, not overdue.
    expect(edfInstallment($member, 3)->status)->toBe('due');
});

test('reminders: 3 days before the 1st, on the 1st, then on the day it is overdue and every 7 days', function () {
    $member = edfJoinAndApprove('remind@example.test', '9876520002');
    Notification::fake();

    $run = function (string $day): void {
        Carbon::setTestNow(Carbon::parse($day));
        (new ProcessEmiDueStatuses)->handle();
        (new SendEmiReminders)->handle();
    };
    $kinds = fn () => EmiReminderLog::where('emi_installment_id', edfInstallment($member, 2)->id)->orderBy('id')->pluck('kind')->all();

    $run('2026-12-28');
    expect($kinds())->toBe([]);

    foreach (['2026-12-29', '2027-01-01', '2027-01-15', '2027-01-31', '2027-02-01', '2027-02-05', '2027-02-08'] as $day) {
        $run($day);
    }

    expect($kinds())->toBe(['upcoming', 'due', 'overdue_1', 'overdue_8']);
});

test('Repurchase EMI and leader schedules use the same rule (1st of the anchor month)', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 20));

    expect(EmiInstallment::dueDateFor(now(), 0)->toDateString())->toBe('2026-12-01')
        ->and(EmiInstallment::dueDateFor(now(), 1)->toDateString())->toBe('2027-01-01')
        ->and(EmiInstallment::unpaidStatusOn(EmiInstallment::dueDateFor(now(), 0), now()))->toBe('due')
        ->and(EmiInstallment::unpaidStatusOn(EmiInstallment::dueDateFor(now(), 1), now()))->toBe('upcoming');

    // A leader assigned on 20-12-2026: EMI #2 is due from 01-12-2026, #3 on 01-01-2027.
    $leader = edfMemberWith('GWL901', [1 => ['2026-06-20', 'paid']]);
    app(GenerateLeaderEmiInstallments::class)($leader);

    expect(edfInstallment($leader, 2)->due_date->toDateString())->toBe('2026-12-01')
        ->and(edfInstallment($leader, 2)->status)->toBe('due')
        ->and(edfInstallment($leader, 3)->due_date->toDateString())->toBe('2027-01-01')
        ->and(edfInstallment($leader, 3)->status)->toBe('upcoming');
});

test('the deploy moves existing EMIs to the 1st, re-checks their status and releases earnings held for a now-due EMI', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 8));

    // Overdue since 06-12 under the old rule; its month (December) has not ended, so it is due again.
    $late = edfMemberWith('GWL910', [
        1 => ['2026-11-05', 'paid'],
        2 => ['2026-12-05', 'overdue'],
        3 => ['2027-01-05', 'upcoming'],
    ]);
    app(WalletLedgerService::class)->creditEarning($late, 'level_income', 500, null, 'Held while overdue');
    expect((float) $late->fresh()->wallet_balance)->toBe(0.0);

    // An upcoming EMI dated later this month is due from 01-12; an older unpaid one stays overdue.
    $other = edfMemberWith('GWL911', [
        1 => ['2026-10-15', 'paid'],
        2 => ['2026-11-15', 'overdue'],
        3 => ['2026-12-20', 'upcoming'],
    ]);
    app(WalletLedgerService::class)->creditEarning($other, 'level_income', 300, null, 'Held while overdue');

    $result = app(MoveEmiDueDatesToFirstOfMonth::class)();

    expect(edfInstallment($late, 1)->due_date->toDateString())->toBe('2026-11-01')
        ->and(edfInstallment($late, 1)->status)->toBe('paid')
        ->and(edfInstallment($late, 2)->due_date->toDateString())->toBe('2026-12-01')
        ->and(edfInstallment($late, 2)->status)->toBe('due')
        ->and(edfInstallment($late, 3)->due_date->toDateString())->toBe('2027-01-01')
        ->and(edfInstallment($late, 3)->status)->toBe('upcoming')
        ->and((float) $late->fresh()->wallet_balance)->toBe(500.0)
        ->and(WalletLedgerEntry::where('member_id', $late->id)->where('status', 'pending')->exists())->toBeFalse();

    expect(edfInstallment($other, 2)->due_date->toDateString())->toBe('2026-11-01')
        ->and(edfInstallment($other, 2)->status)->toBe('overdue')
        ->and(edfInstallment($other, 3)->due_date->toDateString())->toBe('2026-12-01')
        ->and(edfInstallment($other, 3)->status)->toBe('due')
        ->and((float) $other->fresh()->wallet_balance)->toBe(0.0);

    expect($result)->toBe(['moved' => 6, 'status_changed' => 2, 'released' => 500.0]);

    // A second run changes nothing.
    expect(app(MoveEmiDueDatesToFirstOfMonth::class)())->toBe(['moved' => 0, 'status_changed' => 0, 'released' => 0.0]);
});
