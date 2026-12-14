<?php

namespace App\Actions\Auth;

/**
 * DOMAIN_LOGIC.md §2.2: "Password set/reset requires OTP first" — this is a dedicated `purpose=password_reset` OTP,
 * independent of a `login` OTP, so completing a login never incidentally authorizes a password change. T-255: asked for
 * by Customer ID; the code goes to that ID's saved email and mobile.
 */
class RequestPasswordResetOtp
{
    public function __construct(private readonly MemberOtp $memberOtp) {}

    /** @return string where the code went, masked */
    public function __invoke(string $customerId): string
    {
        return $this->memberOtp->send($customerId, 'password_reset');
    }
}
