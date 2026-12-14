<?php

namespace App\Actions\Auth;

/**
 * DOMAIN_LOGIC.md §2.2: OTP login is only possible for an already-Active member — there is no "view my pending status"
 * login. T-255: the member names the ID by its Customer ID; the code goes to that ID's saved email and mobile.
 */
class RequestLoginOtp
{
    public function __construct(private readonly MemberOtp $memberOtp) {}

    /** @return string where the code went, masked */
    public function __invoke(string $customerId): string
    {
        return $this->memberOtp->send($customerId, 'login');
    }
}
