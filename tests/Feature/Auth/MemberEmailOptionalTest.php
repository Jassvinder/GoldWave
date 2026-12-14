<?php

use App\Actions\Auth\MemberOtp;
use App\Actions\Registration\SendWalletPaymentOtp;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Services\Otp\EmailOtpChannel;
use App\Services\Otp\SmsOtpChannel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\RecordingOtpChannel;

/**
 * T-255 — Docs/TEST.md scenario 56 (DOMAIN_LOGIC.md §2.2 "Member email and mobile"): a member's email is optional,
 * email and mobile may repeat among members (never a staff email), and the OTP login / forgot password is asked for by
 * Customer ID.
 */
function meoActive(string $customerId, ?string $email, string $mobile): Member
{
    $user = User::factory()->create(['role' => 'member', 'email' => $email, 'mobile' => $mobile, 'password' => $customerId]);

    return Member::create(['user_id' => $user->id, 'customer_id' => $customerId, 'status' => 'active', 'activated_at' => now()]);
}

function meoJoin(?string $email, string $mobile, string $name = 'Optional Email'): TestResponse
{
    return test()->post('/join', [
        'sponsor_code' => 'GWL900',
        'placement_side' => 'left',
        'gender' => 'male',
        'name' => $name,
        'email' => $email,
        'mobile' => $mobile,
        'membership_plan_id' => MembershipPlan::where('code', 'A')->firstOrFail()->id,
        'payment_mode' => 'cash',
    ]);
}

beforeEach(function () {
    $this->seed();
    RecordingOtpChannel::$sent = [];
    $this->app->bind(EmailOtpChannel::class, RecordingOtpChannel::class);
    $this->app->bind(SmsOtpChannel::class, RecordingOtpChannel::class);
    meoActive('GWL900', 'u@example.test', '9876500001');
});

test('joining with no email, or with an email and mobile someone already uses, is accepted; a staff email is not', function () {
    meoJoin(null, '9876500001', 'No Email')->assertSessionHasNoErrors()->assertRedirect();
    meoJoin('u@example.test', '9876500001', 'Shared Email')->assertSessionHasNoErrors()->assertRedirect();

    expect(User::where('name', 'No Email')->value('email'))->toBeNull()
        ->and(User::where('email', 'u@example.test')->count())->toBe(2)
        ->and(User::where('mobile', '9876500001')->count())->toBe(3);

    $staffEmail = User::where('role', 'super_admin')->value('email');
    meoJoin($staffEmail, '9876500002')->assertSessionHasErrors('email');
    meoJoin('not-an-email', '9876500002')->assertSessionHasErrors('email');
});

test('a Super Admin can clear a member\'s email or give it one another member uses', function () {
    $member = meoActive('GWL901', 'own@example.test', '9876500003');
    $superAdmin = User::where('role', 'super_admin')->firstOrFail();

    $this->actingAs($superAdmin)->patch("/super-admin/members/{$member->id}", ['name' => 'Edited', 'email' => '', 'mobile' => '9876500001'])
        ->assertSessionHasNoErrors();
    expect($member->user->fresh()->email)->toBeNull();

    $this->actingAs($superAdmin)->patch("/super-admin/members/{$member->id}", ['name' => 'Edited', 'email' => 'u@example.test', 'mobile' => '9876500001'])
        ->assertSessionHasNoErrors();
    expect($member->user->fresh()->email)->toBe('u@example.test');

    $this->actingAs($superAdmin)->patch("/super-admin/members/{$member->id}", ['name' => 'Edited', 'email' => $superAdmin->email, 'mobile' => '9876500001'])
        ->assertSessionHasErrors('email');
});

test('OTP by Customer ID logs in the ID whose code it is, even when another member shares the email', function () {
    $upline = Member::where('customer_id', 'GWL900')->firstOrFail();
    $e = meoActive('GWL21', 'u@example.test', '9876500001');

    $this->post('/member/login/otp/request', ['customer_id' => 'GWL21'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'A one-time code has been sent to u***@example.test.');

    $this->post('/member/login/otp/verify', ['customer_id' => 'GWL21', 'otp' => RecordingOtpChannel::$sent['u@example.test']])->assertRedirect();

    $this->assertAuthenticatedAs($e->user);
    expect(auth()->id())->not->toBe($upline->user_id);
});

test('an ID with no email gets no code while SMS is not live, and gets it by SMS once it is', function () {
    meoActive('GWL20', null, '9876500001');

    $this->post('/member/login/otp/request', ['customer_id' => 'GWL20'])
        ->assertSessionHasErrors(['customer_id' => MemberOtp::NO_EMAIL_MESSAGE]);
    $this->post('/member/password/otp/request', ['customer_id' => 'GWL20'])
        ->assertSessionHasErrors(['customer_id' => MemberOtp::NO_EMAIL_MESSAGE]);
    expect(RecordingOtpChannel::$sent)->toBe([]);

    config(['notifications.sms_driver' => 'msg91']);

    $this->post('/member/login/otp/request', ['customer_id' => 'GWL20'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'A one-time code has been sent to ******0001.');
    expect(RecordingOtpChannel::$sent)->toHaveKey('9876500001');
});

test('forgot password by Customer ID changes only that person\'s password', function () {
    $upline = Member::where('customer_id', 'GWL900')->firstOrFail();
    $e = meoActive('GWL21', 'u@example.test', '9876500001');

    $this->post('/member/password/otp/request', ['customer_id' => 'GWL21'])->assertSessionHasNoErrors();
    $this->post('/member/password/otp/verify', ['customer_id' => 'GWL21', 'otp' => RecordingOtpChannel::$sent['u@example.test']])
        ->assertSessionHasNoErrors();
    $this->post('/member/password/set', ['password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertRedirect();

    expect(Hash::check('NewPassword123!', $e->user->fresh()->password))->toBeTrue()
        ->and(Hash::check('GWL900', $upline->user->fresh()->password))->toBeTrue();
});

test('a wallet payment code is refused for a payer with no email while wallet SMS is off', function () {
    Mail::fake();
    $payer = meoActive('GWL30', null, '9876500004');
    config(['otp.wallet_payment.sms_enabled' => false]);

    $this->actingAs($payer->user)->get('/member/register-new')
        ->assertInertia(fn ($page) => $page->where('wallet_hold_message', SendWalletPaymentOtp::NO_EMAIL_MESSAGE));
    $this->actingAs($payer->user)->postJson('/member/register-new/wallet-otp')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['wallet_otp' => SendWalletPaymentOtp::NO_EMAIL_MESSAGE]);

    config(['otp.wallet_payment.sms_enabled' => true]);
    $this->actingAs($payer->user)->postJson('/member/register-new/wallet-otp')->assertOk();
});

test('the staff login form ignores a member who shares the email typed', function () {
    $superAdmin = User::where('role', 'super_admin')->firstOrFail();
    $superAdmin->update(['password' => 'staff-password']);
    // A member row with the same email (created directly; validation would refuse it).
    meoActive('GWL40', $superAdmin->email, '9876500005')->user->update(['password' => 'member-password']);

    $this->post('/login', ['email' => $superAdmin->email, 'password' => 'member-password']);
    $this->assertGuest();

    $this->post('/login', ['email' => $superAdmin->email, 'password' => 'staff-password']);
    $this->assertAuthenticatedAs($superAdmin);
});

test('a member with no email can still save their Settings profile, and cannot add an email there', function () {
    $member = meoActive('GWL50', null, '9876500006');

    $this->actingAs($member->user)->patch('/settings/profile', ['name' => 'New Name', 'email' => ''])->assertSessionHasNoErrors();
    expect($member->user->fresh()->name)->toBe('New Name')
        ->and($member->user->fresh()->email)->toBeNull();

    $this->actingAs($member->user)->patch('/settings/profile', ['name' => 'New Name', 'email' => 'mine@example.test'])
        ->assertSessionHasErrors('email');
});
