<?php

namespace App\Http\Requests\Registration;

use App\Models\User;
use App\Services\Payments\PaymentModes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * DOMAIN_LOGIC.md §12.2(b) — T-153, Assisted Registration. Identical to the
 * public `RegisterMemberRequest` except `payment_mode` also accepts
 * `wallet` — funding the new member's registration from the *logged-in*
 * Member's or Store's own wallet, never the new member's own (they don't
 * have one yet). The payer's identity always comes from the authenticated
 * session, never a request field, so it can't be spoofed to someone else's
 * wallet.
 */
class AssistedRegisterMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sponsor_code' => ['required', 'string', 'max:20'],
            'placement_side' => ['required', 'in:left,right'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:male,female,other'],
            // T-255 (DOMAIN_LOGIC.md §2.2) — email optional; email and mobile may repeat among members.
            'email' => User::memberEmailRules(),
            'mobile' => ['required', 'digits:10'],
            // T-237 — a plan switched Off on Membership Plans cannot be joined (DOMAIN_LOGIC.md §3.3).
            'membership_plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')->where('is_active', true)],
            // T-251 — several IDs are paid together by Cash or GPay/UPI only; a wallet payment stays one ID (§3.4).
            'payment_mode' => ['required', Rule::in($this->severalIds() ? PaymentModes::NEEDS_APPROVAL : PaymentModes::offered(withWallet: true))],
            ...PaymentModes::upiProofRules('payment_mode'),
            'id_count' => RegisterMemberRequest::idCountRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return RegisterMemberRequest::idCountMessages($this->severalIds());
    }

    public function severalIds(): bool
    {
        return (int) $this->input('id_count', 1) > 1;
    }
}
