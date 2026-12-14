<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\OtpService;
use App\Support\MemberIds;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class VerifyLoginOtp
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly MemberOtp $memberOtp,
    ) {}

    public function __invoke(string $customerId, string $code): User
    {
        if (! $this->otp->verify(MemberOtp::identifier($customerId), 'login', $code)) {
            throw ValidationException::withMessages(['otp' => 'Invalid or expired code.']);
        }

        // Re-checked: the ID may have been blocked since the code was sent.
        $member = $this->memberOtp->activeMember($customerId, 'otp');
        $user = $member->user;

        Auth::login($user);
        session(['goldwave_login_method' => 'otp']);
        Portal::stamp(Portal::MEMBER);
        // T-255 — the code was asked for this Customer ID, so the person starts on it (T-251 Switch ID lists the rest).
        MemberIds::select($member);

        return $user;
    }
}
