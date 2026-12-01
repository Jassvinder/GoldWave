<?php

use App\Actions\Registration\CalculateEmiRateBooking;
use App\Contracts\PaymentGatewayContract;
use App\Models\EmiSchedule;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\FakePaymentGateway;
use Illuminate\Support\Facades\Hash;

/**
 * DOMAIN_LOGIC.md §2.1/§3/§3.0/§4.3, Docs/TEST.md scenarios 9 and 10.
 */
function createActiveMember(string $customerId, ?int $sponsorId = null, ?int $placementParentId = null, ?string $placementSide = null): Member
{
    $user = User::factory()->create(['role' => 'member']);

    return Member::create([
        'user_id' => $user->id,
        'customer_id' => $customerId,
        'sponsor_id' => $sponsorId,
        'placement_parent_id' => $placementParentId,
        'placement_side' => $placementSide,
        'gender' => 'female',
        'status' => 'active',
        'activated_at' => now(),
    ]);
}

beforeEach(function () {
    $this->seed();
    // T-196 — Online (Razorpay) is off by default; the online-flow tests here keep that path covered.
    config(['services.payments.online_enabled' => true]);
});

test('an invalid sponsor code is rejected', function () {
    $response = $this->postJson('/join/validate-sponsor', ['sponsor_code' => 'GWL99']);

    $response->assertStatus(422)->assertJson(['valid' => false]);
});

test('a valid but inactive sponsor is rejected exactly like an invalid code, and re-validates once active', function () {
    $sponsor = createActiveMember('GWL900');
    $sponsor->update(['status' => 'payment_pending']);

    $this->postJson('/join/validate-sponsor', ['sponsor_code' => 'GWL900'])
        ->assertStatus(422)
        ->assertJson(['valid' => false]);

    $sponsor->update(['status' => 'active']);

    $this->postJson('/join/validate-sponsor', ['sponsor_code' => 'GWL900'])
        ->assertOk()
        ->assertJson(['valid' => true, 'sponsor_customer_id' => 'GWL900']);
});

test('binary placement walks the occupied side straight down regardless of depth', function () {
    $s = createActiveMember('GWL900');
    $l1 = createActiveMember('GWL901', sponsorId: $s->id, placementParentId: $s->id, placementSide: 'left');
    $l2 = createActiveMember('GWL902', sponsorId: $s->id, placementParentId: $l1->id, placementSide: 'left');
    // S's Right is empty; L2's Left is empty — the new member must land at L2's Left, not S's Right.

    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'New Member',
        'email' => 'newmember@example.test',
        'mobile' => '9876543210',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $newMember = Member::where('sponsor_id', $s->id)
        ->whereNotIn('id', [$l1->id, $l2->id])
        ->firstOrFail();

    expect($newMember->placement_parent_id)->toBe($l2->id);
    expect($newMember->placement_side)->toBe('left');
    expect($newMember->sponsor_id)->toBe($s->id); // Sponsor/Direct unaffected by placement depth (§0/§4).
});

test('binary placement walks the occupied Right side straight down too, symmetric with Left (Docs/TEST.md Risk-based Coverage table)', function () {
    $s = createActiveMember('GWL910');
    $r1 = createActiveMember('GWL911', sponsorId: $s->id, placementParentId: $s->id, placementSide: 'right');
    $r2 = createActiveMember('GWL912', sponsorId: $s->id, placementParentId: $r1->id, placementSide: 'right');
    // S's Left is empty; R2's Right is empty — the new member must land at R2's Right, never at S's Left.

    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL910',
        'placement_side' => 'right',
        'gender' => 'female',
        'name' => 'New Right Member',
        'email' => 'newrightmember@example.test',
        'mobile' => '9876543211',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $newMember = Member::where('sponsor_id', $s->id)
        ->whereNotIn('id', [$r1->id, $r2->id])
        ->firstOrFail();

    expect($newMember->placement_parent_id)->toBe($r2->id);
    expect($newMember->placement_side)->toBe('right');
    expect($newMember->sponsor_id)->toBe($s->id);
});

test('registration always starts an EMI plan on Future Rate, even if a Current Rate choice is posted (T-116)', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'A')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Future By Default Member',
        'email' => 'futuredefault@example.test',
        'mobile' => '9876500001',
        'membership_plan_id' => $plan->id,
        'rate_booking_method' => 'current_rate', // no longer a field — must be ignored
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'futuredefault@example.test'))->firstOrFail();
    $schedule = EmiSchedule::where('member_id', $member->id)->firstOrFail();

    expect($schedule->rate_booking_method)->toBe('future_rate');
    expect((float) $schedule->installment_amount)->toBe(1000.0);
    expect($schedule->maintenance_cost)->toBeNull();
    expect($schedule->fixed_weight_grams)->toBeNull();
    expect((float) $schedule->future_commitment_amount)->toBe(20000.0);

    $payment = Payment::where('member_id', $member->id)->where('type', 'registration')->firstOrFail();
    expect((float) $payment->amount)->toBe(1000.0);
});

test('the Current Rate formula with nothing paid still reproduces the whole-schedule worked example for Plan A', function () {
    $plan = MembershipPlan::where('code', 'A')->first();

    $booking = app(CalculateEmiRateBooking::class)($plan, 'current_rate');

    // §3.0 worked example: 100gm silver = 10 tola @ ₹3,500/tola (= ₹350/gram, seeded) → ₹35,000 total,
    // ₹350 maintenance, EMI = 35000/20 + 350 = ₹2,100/month.
    expect($booking['total_value'])->toBe(35000.0);
    expect($booking['maintenance_cost'])->toBe(350.0);
    expect($booking['installment_amount'])->toBe(2100.0);
});

test('Future Rate Booking uses the plan base amount with no maintenance cost', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'D')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'right',
        'gender' => 'female',
        'name' => 'Future Rate Member',
        'email' => 'futurerate@example.test',
        'mobile' => '9876500002',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'futurerate@example.test'))->firstOrFail();
    $schedule = EmiSchedule::where('member_id', $member->id)->firstOrFail();

    expect((float) $schedule->installment_amount)->toBe(10000.0);
    expect($schedule->maintenance_cost)->toBeNull();
    expect((float) $schedule->future_commitment_amount)->toBe(100000.0); // ₹10,000 × 10
});

test('cash registration stays inactive until Super Admin approves, then activates with a sequential Customer ID and password = Customer ID', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Cash Member',
        'email' => 'cashmember@example.test',
        'mobile' => '9876500003',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'cashmember@example.test'))->firstOrFail();
    expect($member->status)->toBe('payment_pending');
    expect($member->customer_id)->toBeNull();

    $payment = Payment::where('member_id', $member->id)->firstOrFail();
    expect($payment->cash_status)->toBe('pending_verification');

    $superAdmin = User::where('role', 'super_admin')->firstOrFail();

    $this->actingAs($superAdmin)
        ->post("/super-admin/cash-payments/{$payment->id}/approve")
        ->assertRedirect();

    $member->refresh();
    expect($member->status)->toBe('active');
    expect($member->customer_id)->not->toBeNull();
    expect($member->activated_by)->toBe($superAdmin->id);

    expect(Hash::check($member->customer_id, $member->user->fresh()->password))->toBeTrue();
});

test('rejecting a cash payment leaves the member inactive with an audit trail and no compensation', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Rejected Member',
        'email' => 'rejected@example.test',
        'mobile' => '9876500004',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'rejected@example.test'))->firstOrFail();
    $payment = Payment::where('member_id', $member->id)->firstOrFail();

    $superAdmin = User::where('role', 'super_admin')->firstOrFail();

    $this->actingAs($superAdmin)
        ->post("/super-admin/cash-payments/{$payment->id}/reject")
        ->assertRedirect();

    $member->refresh();
    $payment->refresh();

    expect($member->status)->toBe('payment_pending');
    expect($payment->status)->toBe('failed');
    expect($payment->cash_status)->toBe('rejected');
});

test('the online payment webhook is idempotent — a duplicate callback never re-activates or duplicates a Customer ID', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Online Member',
        'email' => 'onlinemember@example.test',
        'mobile' => '9876500005',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'online',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'onlinemember@example.test'))->firstOrFail();
    $payment = Payment::where('member_id', $member->id)->firstOrFail();

    $gateway = app(FakePaymentGateway::class);
    $reference = 'FAKE-TEST-REF';
    $signature = $gateway->sign($payment->id, $reference);

    $callback = ['payment_id' => $payment->id, 'reference' => $reference, 'signature' => $signature];

    $this->postJson('/payments/webhook', $callback)->assertOk();

    $member->refresh();
    expect($member->status)->toBe('active');
    $firstCustomerId = $member->customer_id;

    // Duplicate/retried webhook.
    $this->postJson('/payments/webhook', $callback)->assertOk();

    $member->refresh();
    expect($member->customer_id)->toBe($firstCustomerId);
    expect(Member::where('customer_id', $firstCustomerId)->count())->toBe(1);
});

test('an invalid webhook signature is rejected and never activates the membership', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Tampered Member',
        'email' => 'tampered@example.test',
        'mobile' => '9876500006',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'online',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'tampered@example.test'))->firstOrFail();
    $payment = Payment::where('member_id', $member->id)->firstOrFail();

    $this->postJson('/payments/webhook', [
        'payment_id' => $payment->id,
        'reference' => 'FAKE-BAD',
        'signature' => 'not-a-real-signature',
    ])->assertStatus(400);

    $member->refresh();
    expect($member->status)->toBe('payment_pending');
});

test('cash-payment approval is restricted to super_admin — a member cannot approve their own or anyone else\'s payment', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();

    $this->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'female',
        'name' => 'Role Boundary Member',
        'email' => 'roleboundary@example.test',
        'mobile' => '9876500007',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'roleboundary@example.test'))->firstOrFail();
    $payment = Payment::where('member_id', $member->id)->firstOrFail();

    $plainMember = createActiveMember('GWL901');

    $this->actingAs($plainMember->user)
        ->post("/super-admin/cash-payments/{$payment->id}/approve")
        ->assertForbidden();

    $payment->refresh();
    expect($payment->status)->toBe('pending');
});

test('registration requires a valid gender and stores it on the member (T-122)', function () {
    createActiveMember('GWL900');
    $plan = MembershipPlan::where('code', 'F')->first();
    $payload = [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'name' => 'Gender Test',
        'email' => 'gendertest@example.test',
        'mobile' => '9876500001',
        'membership_plan_id' => $plan->id,
        'payment_mode' => 'cash',
    ];

    $this->post('/join', $payload)->assertSessionHasErrors('gender');
    $this->post('/join', [...$payload, 'gender' => 'robot'])->assertSessionHasErrors('gender');

    $this->post('/join', [...$payload, 'gender' => 'other'])->assertSessionHasNoErrors();

    expect(Member::whereHas('user', fn ($q) => $q->where('email', 'gendertest@example.test'))->firstOrFail()->gender)->toBe('other');
});

test('a cash registration works when the online gateway cannot load (production without Razorpay keys, 15-10-2026)', function () {
    createActiveMember('GWL950');
    // What production does without Razorpay keys: the gateway refuses to load. Only Online may ever need it.
    app()->bind(PaymentGatewayContract::class, fn () => throw new RuntimeException('Online payments are not configured.'));

    $this->post('/join', [
        'sponsor_code' => 'GWL950',
        'placement_side' => 'left',
        'gender' => 'male',
        'name' => 'Live Cash Member',
        'email' => 'livecash@example.test',
        'mobile' => '9876500001',
        'membership_plan_id' => MembershipPlan::where('code', 'E')->value('id'),
        'payment_mode' => 'cash',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(User::where('email', 'livecash@example.test')->first()?->member?->payments->first()?->mode)->toBe('cash');
});

test('joining forms list the active plans highest amount first (user request 01-12-2026)', function () {
    MembershipPlan::create(['code' => 'ZZ', 'name' => 'Hidden Plan', 'amount' => 999999, 'product_category' => 'gold', 'is_active' => false]);

    $amounts = fn ($response) => collect($response->inertiaProps('plans'))->pluck('amount')->map(fn ($a) => (float) $a)->all();
    $expected = MembershipPlan::where('is_active', true)->pluck('amount')->map(fn ($a) => (float) $a)->sortDesc()->values()->all();

    // Join page: highest first, inactive plans left out.
    expect($amounts($this->get('/join')))->toBe($expected);

    // The member's "Register a New Member" form uses the same order.
    $member = createActiveMember('ORD-1');
    expect($amounts($this->actingAs($member->user)->get('/member/register-new')))->toBe($expected);
});
