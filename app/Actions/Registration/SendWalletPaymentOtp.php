<?php

namespace App\Actions\Registration;

use App\Actions\Payout\SubmitPayoutRequest;
use App\Contracts\SmsGatewayContract;
use App\Mail\WalletPaymentOtpMail;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * DOMAIN_LOGIC.md §12.2(d) — T-215. Sends the 6-digit code a Member must enter before paying a new member's
 * registration from their own wallet. It goes to the payer's registered email; with
 * `WALLET_OTP_SMS_ENABLED` it also goes by SMS to the registered mobile. With no email saved (T-255) it goes by SMS only,
 * or is refused when wallet SMS is off. The code is tied to the payer's account
 * (`user:<id>`), never to an address typed into the form.
 */
class SendWalletPaymentOtp
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly SmsGatewayContract $sms,
    ) {}

    /** @return string the masked email (or, with no email, mobile) the code went to */
    public function __invoke(User $payer, ?string $newMemberName, ?string $planName): string
    {
        self::ensureNoHold($payer, 'wallet_otp');

        $identifier = self::identifier($payer);
        $wait = (int) config('otp.wallet_payment.resend_after_seconds');
        $lastIssuedAt = $this->otp->lastIssuedAt($identifier, 'wallet_payment');

        if ($lastIssuedAt !== null && $lastIssuedAt->copy()->addSeconds($wait)->isFuture()) {
            $seconds = (int) ceil(now()->diffInSeconds($lastIssuedAt->copy()->addSeconds($wait)));

            throw ValidationException::withMessages([
                'wallet_otp' => "Please wait {$seconds} seconds before asking for a new code.",
            ]);
        }

        $bySms = config('otp.wallet_payment.sms_enabled') && filled($payer->mobile);

        if (self::destination($payer) === null) {
            throw ValidationException::withMessages(['wallet_otp' => self::NO_EMAIL_MESSAGE]);
        }

        $code = $this->otp->issue($identifier, filled($payer->email) ? 'email' : 'sms', 'wallet_payment');

        if (filled($payer->email)) {
            Mail::to($payer->email)->send(new WalletPaymentOtpMail($code, $newMemberName, $planName));
        }

        if ($bySms) {
            $this->sms->send(
                (string) $payer->mobile,
                "Your GoldWave wallet payment code is {$code}. It approves paying a new member's registration from your wallet and is valid for 10 minutes. Do not share it with anyone.",
                'wallet_payment_otp',
            );
        }

        return (string) self::destination($payer);
    }

    /**
     * Where the payer's code goes, masked: their email, or — T-255, email is optional — their mobile when wallet SMS is
     * on. Null when it cannot be sent anywhere.
     */
    public static function destination(User $payer): ?string
    {
        if (filled($payer->email)) {
            return self::maskEmail($payer->email);
        }

        return config('otp.wallet_payment.sms_enabled') && filled($payer->mobile)
            ? OtpService::maskMobile((string) $payer->mobile)
            : null;
    }

    public const NO_EMAIL_MESSAGE = 'No email is saved for your ID, so a wallet payment code cannot be sent. Ask the GoldWave office to add your email, or pay by Cash or GPay/UPI.';

    public static function identifier(User $payer): string
    {
        return "user:{$payer->id}";
    }

    /** Refuses during the 48-hour hold that follows an email/mobile change. */
    public static function ensureNoHold(User $payer, string $errorKey): void
    {
        // T-231 (DOMAIN_LOGIC.md §2.3) — a Payout Hold or Account Block also stops wallet-paid registrations.
        if ($payer->member?->cannotTakeMoneyOut()) {
            throw ValidationException::withMessages([$errorKey => SubmitPayoutRequest::ON_HOLD_MESSAGE]);
        }

        $holdUntil = $payer->walletPaymentHoldUntil();

        if ($holdUntil !== null) {
            throw ValidationException::withMessages([
                $errorKey => self::holdMessage($holdUntil->format('d-m-Y h:i A')),
            ]);
        }
    }

    public static function holdMessage(string $until): string
    {
        return "Your email or mobile was changed recently. Wallet payments are available again after {$until}.";
    }

    /** `jassi@gmail.com` → `ja***@gmail.com`. */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 2).'***@'.$domain;
    }
}
