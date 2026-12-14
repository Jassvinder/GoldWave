<?php

namespace App\Actions\Auth;

use App\Models\Member;
use App\Services\OtpService;
use Illuminate\Validation\ValidationException;

/**
 * T-255 (DOMAIN_LOGIC.md §2.2) — what the OTP login and the forgot-password flow share: the member names an ID by its
 * **Customer ID** (members may share an email or mobile, so those cannot find the account), and the code goes to that
 * ID's saved email and mobile. Only an active, unblocked ID gets a code.
 */
class MemberOtp
{
    public const NO_EMAIL_MESSAGE = 'No email is saved for this Customer ID, so a code cannot be sent. Log in with your Customer ID and password, or ask the GoldWave office to reset your password.';

    public function __construct(private readonly OtpService $otp) {}

    /** The `otp_codes.identifier` for this Customer ID. */
    public static function identifier(string $customerId): string
    {
        return 'customer:'.self::normalize($customerId);
    }

    /** The active, unblocked member with this Customer ID, or a validation error on `$errorKey`. */
    public function activeMember(string $customerId, string $errorKey): Member
    {
        $member = Member::where('customer_id', self::normalize($customerId))->with('user')->first();

        if ($member === null || $member->status !== 'active' || $member->user === null) {
            throw ValidationException::withMessages([$errorKey => 'No active GoldWave membership found for this Customer ID.']);
        }

        if ($member->isBlocked()) {
            throw ValidationException::withMessages([$errorKey => Member::BLOCKED_LOGIN_MESSAGE]);
        }

        return $member;
    }

    /**
     * Sends a new code for this Customer ID. Refused when nothing would reach the member: no email saved and SMS not live.
     *
     * @param  'login'|'password_reset'  $purpose
     * @return string where it went, e.g. "ja***@gmail.com"
     */
    public function send(string $customerId, string $purpose): string
    {
        $member = $this->activeMember($customerId, 'customer_id');
        $user = $member->user;

        if (blank($user->email) && ! ($this->otp->smsIsLive() && filled($user->mobile))) {
            throw ValidationException::withMessages(['customer_id' => self::NO_EMAIL_MESSAGE]);
        }

        return implode(' and ', $this->otp->requestForUser(self::identifier($customerId), $user, $purpose));
    }

    private static function normalize(string $customerId): string
    {
        return strtoupper(trim($customerId));
    }
}
