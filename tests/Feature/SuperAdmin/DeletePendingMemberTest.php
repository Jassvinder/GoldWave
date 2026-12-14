<?php

use App\Actions\Registration\PurgeUnpaidRegistrations;
use App\Actions\Registration\RegisterMemberIds;
use App\Models\EmiSchedule;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\PaymentBatch;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/**
 * T-256 — Docs/TEST.md scenario 57 (DOMAIN_LOGIC.md §2.2a): Super Admin or the company Admin deletes a not-yet-active
 * ID at once, with its whole request, under the monthly clean-up's keep rules.
 */
function dpmJoin(string $name, string $mobile, int $count = 1): Member
{
    return app(RegisterMemberIds::class)->forNewPerson([
        'sponsor_code' => 'DPM-S',
        'placement_side' => 'left',
        'gender' => 'male',
        'name' => $name,
        'email' => null,
        'mobile' => $mobile,
        'membership_plan_id' => MembershipPlan::where('code', 'A')->firstOrFail()->id,
        'payment_mode' => 'cash',
        'id_count' => $count,
    ])->first();
}

function dpmDelete(User $staff, Member $member, string $reason = 'Duplicate entry'): TestResponse
{
    return test()->actingAs($staff)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete("/super-admin/members/{$member->id}", ['reason' => $reason]);
}

beforeEach(function () {
    $this->seed();
    Notification::fake();
    Member::create([
        'user_id' => User::factory()->create(['role' => 'member'])->id,
        'customer_id' => 'DPM-S',
        'status' => 'active',
        'activated_at' => now(),
    ]);
});

test('the company Admin deletes a pending cash joining with its payment, EMI schedule and login; members and Store Admins cannot', function () {
    Log::spy();
    $p = dpmJoin('Pending Person', '9876530001');
    $userId = $p->user_id;
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get("/super-admin/members/{$p->id}")
        ->assertInertia(fn ($page) => $page->where('delete_pending', ['id_count' => 1, 'keeps_login' => false, 'blocker' => null]));

    $member = Member::where('customer_id', 'DPM-S')->firstOrFail();
    $this->actingAs($member->user)->delete("/super-admin/members/{$p->id}", ['reason' => 'x'])->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'store_admin']))->delete("/super-admin/members/{$p->id}", ['reason' => 'x'])->assertForbidden();

    dpmDelete($admin, $p, '')->assertSessionHasErrors('reason');

    dpmDelete($admin, $p)->assertRedirect('/super-admin/members')->assertSessionHas('status', 'Deleted 1 pending ID.');

    expect(Member::find($p->id))->toBeNull()
        ->and(User::find($userId))->toBeNull()
        ->and(Payment::where('member_id', $p->id)->count())->toBe(0)
        ->and(EmiSchedule::where('member_id', $p->id)->count())->toBe(0);

    Log::shouldHaveReceived('info')->withArgs(fn ($message, $context = []) => $message === 'Pending ID deleted by staff'
        && $context['member_ids'] === [$p->id] && $context['reason'] === 'Duplicate entry' && $context['deleted_by'] === $admin->id);

    // Its place under the sponsor is free for the next joining.
    $next = dpmJoin('Next Person', '9876530002');
    expect($next->placement_parent_id)->toBe($member->id)->and($next->placement_side)->toBe('left');
});

test('deleting one ID of a 3-ID request deletes all three and their batch', function () {
    $first = dpmJoin('Three IDs', '9876530003', 3);
    $ids = Member::where('user_id', $first->user_id)->orderBy('id')->get();
    $superAdmin = User::where('role', 'super_admin')->firstOrFail();

    $this->actingAs($superAdmin)->get("/super-admin/members/{$ids[1]->id}")
        ->assertInertia(fn ($page) => $page->where('delete_pending.id_count', 3));

    dpmDelete($superAdmin, $ids[1])->assertSessionHas('status', 'Deleted 3 pending IDs.');

    expect(Member::whereIn('id', $ids->pluck('id'))->count())->toBe(0)
        ->and(PaymentBatch::count())->toBe(0)
        ->and(User::find($first->user_id))->toBeNull();
});

test('a GPay/UPI payment waiting for approval must be rejected first; someone below or an active member is refused', function () {
    $superAdmin = User::where('role', 'super_admin')->firstOrFail();

    $upi = dpmJoin('Upi Person', '9876530004');
    $upi->payments()->update(['mode' => 'upi', 'upi_reference' => 'UPI777777']);

    $blocker = PurgeUnpaidRegistrations::KEEP_MESSAGES['gpay_upi_waiting_for_approval'];
    $this->actingAs($superAdmin)->get("/super-admin/members/{$upi->id}")
        ->assertInertia(fn ($page) => $page->where('delete_pending.blocker', $blocker));
    dpmDelete($superAdmin, $upi)->assertSessionHasErrors(['delete' => $blocker]);
    expect(Member::find($upi->id))->not->toBeNull();

    $upi->payments()->update(['status' => 'failed', 'cash_status' => 'rejected']);
    dpmDelete($superAdmin, $upi)->assertSessionHasNoErrors();
    expect(Member::find($upi->id))->toBeNull();

    // A pending parent with a joining placed under it.
    $parent = dpmJoin('Parent', '9876530005');
    $child = dpmJoin('Child', '9876530006');
    expect($child->placement_parent_id)->toBe($parent->id);
    dpmDelete($superAdmin, $parent)->assertSessionHasErrors(['delete' => PurgeUnpaidRegistrations::KEEP_MESSAGES['has_members_below']]);

    // An active member has no Delete at all, and the request is refused.
    $sponsor = Member::where('customer_id', 'DPM-S')->firstOrFail();
    $this->actingAs($superAdmin)->get("/super-admin/members/{$sponsor->id}")
        ->assertInertia(fn ($page) => $page->where('delete_pending', null));
    dpmDelete($superAdmin, $sponsor)->assertSessionHasErrors('delete');
    expect(Member::find($sponsor->id))->not->toBeNull();
});

test('deleting an unpaid "Add ID" keeps the person\'s login and first ID', function () {
    $first = Member::where('customer_id', 'DPM-S')->firstOrFail();
    $superAdmin = User::where('role', 'super_admin')->firstOrFail();
    $added = app(RegisterMemberIds::class)->forExistingPerson($first->user, [
        'id_count' => 1,
        'membership_plan_id' => MembershipPlan::where('code', 'A')->firstOrFail()->id,
        'parent_code' => 'DPM-S',
        'placement_side' => 'right',
        'payment_mode' => 'cash',
    ], $superAdmin)->sole();

    $this->actingAs($superAdmin)->get("/super-admin/members/{$added->id}")
        ->assertInertia(fn ($page) => $page->where('delete_pending.keeps_login', true));

    dpmDelete($superAdmin, $added)->assertSessionHasNoErrors();

    expect(Member::find($added->id))->toBeNull()
        ->and(Member::find($first->id))->not->toBeNull()
        ->and(User::find($first->user_id))->not->toBeNull();
});

test('a stale password is asked inside the dialog', function () {
    $p = dpmJoin('Stale Password', '9876530007');

    $this->actingAs(User::where('role', 'super_admin')->firstOrFail())
        ->delete("/super-admin/members/{$p->id}", ['reason' => 'Duplicate entry'])
        ->assertSessionHasErrors('confirm_password');

    expect(Member::find($p->id))->not->toBeNull();
});
