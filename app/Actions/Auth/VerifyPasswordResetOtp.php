<?php

namespace App\Actions\Auth;

use App\Services\OtpService;
use Illuminate\Validation\ValidationException;

/**
 * On success, marks the current session as OTP-verified-for-password-reset
 * for a short window — SetNewPassword refuses to run without this, which is
 * what makes OTP verification "the only gate for password changes"
 * (DOMAIN_LOGIC.md §2.2) structurally true rather than a UI-only guard.
 * T-255: the code belongs to a Customer ID; the new password is for that ID's person (their one login).
 */
class VerifyPasswordResetOtp
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly MemberOtp $memberOtp,
    ) {}

    public function __invoke(string $customerId, string $code): void
    {
        if (! $this->otp->verify(MemberOtp::identifier($customerId), 'password_reset', $code)) {
            throw ValidationException::withMessages(['otp' => 'Invalid or expired code.']);
        }

        $member = $this->memberOtp->activeMember($customerId, 'otp');

        session([
            'password_reset_verified_user_id' => $member->user_id,
            'password_reset_verified_until' => now()->addMinutes(10)->timestamp,
        ]);
    }
}
