import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    COMBINED_MODES,
    IdCountField,
    paymentOptionsFor,
} from '@/components/id-count-field';
import InputError from '@/components/input-error';
import FormErrorSummary, {
    SponsorRequiredHint,
} from '@/components/form-error-summary';
import { PlanPicker } from '@/components/plan-picker';
import type { Plan } from '@/components/plan-picker';
import {
    PaymentModePicker,
    type PaymentMode,
    type PaymentOptions,
} from '@/components/payment-mode-picker';
import { PublicLogoLink } from '@/components/public-logo-link';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { privacy, refund, terms } from '@/routes/legal';
import { login as memberLogin } from '@/routes/member';
import { store, validateSponsor } from '@/routes/registration';

type Props = {
    plans: Plan[];
    /** T-162 — set when the page was opened from a member's registration link. */
    referral: {
        sponsor_customer_id: string;
        sponsor_name: string | null;
    } | null;
    referral_invalid: boolean;
    payment_options: PaymentOptions;
    /** T-251 — most IDs one person may register at once (`max_ids_per_person`). */
    id_limit: number;
};

type SponsorState =
    | { status: 'idle' }
    | { status: 'checking' }
    | { status: 'valid'; name: string | null; customerId: string }
    | { status: 'invalid'; message: string };

export default function Register({
    plans,
    referral,
    referral_invalid,
    payment_options,
    id_limit,
}: Props) {
    const [sponsor, setSponsor] = useState<SponsorState>(
        referral
            ? {
                  status: 'valid',
                  name: referral.sponsor_name,
                  customerId: referral.sponsor_customer_id,
              }
            : { status: 'idle' },
    );

    const form = useForm({
        sponsor_code: referral?.sponsor_customer_id ?? '',
        placement_side: 'left' as 'left' | 'right',
        name: '',
        gender: '' as 'male' | 'female' | 'other' | '',
        email: '',
        mobile: '',
        membership_plan_id: '' as number | '',
        payment_mode: 'cash' as PaymentMode,
        upi_reference: '',
        upi_screenshot: null as File | null,
        id_count: 1,
    });

    const planAmount = plans.find(
        (p) => p.id === form.data.membership_plan_id,
    )?.amount;
    const idCount = form.data.id_count;

    function changeIdCount(count: number) {
        form.setData((data) => ({
            ...data,
            id_count: count,
            // Several IDs are paid together by Cash or GPay/UPI only.
            payment_mode:
                count > 1 && !COMBINED_MODES.includes(data.payment_mode)
                    ? 'cash'
                    : data.payment_mode,
        }));
        form.clearErrors('id_count', 'payment_mode');
    }

    async function checkSponsorCode(code: string) {
        if (!code) {
            setSponsor({ status: 'idle' });
            return;
        }

        setSponsor({ status: 'checking' });

        const xsrfToken = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );

        const response = await fetch(validateSponsor.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrfToken,
            },
            body: JSON.stringify({ sponsor_code: code }),
        });

        const body = await response.json();

        if (response.ok && body.valid) {
            setSponsor({
                status: 'valid',
                name: body.sponsor_name,
                customerId: body.sponsor_customer_id,
            });
        } else {
            setSponsor({
                status: 'invalid',
                message: body.message ?? 'Invalid sponsor code.',
            });
        }
    }

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post(store.url(), { preserveScroll: 'errors' });
    }

    return (
        <>
            <Head title="Join GoldWave" />

            <div className="mx-auto flex min-h-screen max-w-2xl flex-col justify-center gap-6 px-4 py-10">
                <PublicLogoLink />

                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl">
                            Join GoldWave
                        </CardTitle>
                        <CardDescription>
                            {referral
                                ? `You were invited by ${referral.sponsor_name ?? referral.sponsor_customer_id}. Fill in your details to join.`
                                : "Enter your sponsor's code to begin registration."}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-6">
                            {/* Sponsor code */}
                            <div className="grid gap-2">
                                <Label htmlFor="sponsor_code">
                                    Invitation / Sponsor Code
                                </Label>
                                <Input
                                    id="sponsor_code"
                                    value={form.data.sponsor_code}
                                    onChange={(e) =>
                                        form.setData(
                                            'sponsor_code',
                                            e.target.value,
                                        )
                                    }
                                    onBlur={(e) =>
                                        checkSponsorCode(e.target.value)
                                    }
                                    placeholder="GWL01"
                                    required
                                    // A registration link fixes the sponsor — the link belongs to that member.
                                    readOnly={referral !== null}
                                    className={
                                        referral ? 'bg-muted' : undefined
                                    }
                                />
                                {referral_invalid && (
                                    <p className="text-muted-foreground text-sm">
                                        This invitation link is not valid —
                                        please enter your sponsor&apos;s code.
                                    </p>
                                )}
                                {sponsor.status === 'checking' && (
                                    <p className="text-muted-foreground text-sm">
                                        Checking…
                                    </p>
                                )}
                                {sponsor.status === 'valid' && (
                                    <p className="text-sm text-green-600">
                                        Sponsor:{' '}
                                        {sponsor.name ?? sponsor.customerId} (
                                        {sponsor.customerId})
                                    </p>
                                )}
                                {sponsor.status === 'invalid' && (
                                    <p className="text-destructive text-sm">
                                        {sponsor.message}
                                    </p>
                                )}
                                <InputError
                                    message={form.errors.sponsor_code}
                                />
                            </div>

                            {/* Placement side */}
                            <div className="grid gap-2">
                                <Label>Placement Side</Label>
                                <div className="flex gap-2">
                                    {(['left', 'right'] as const).map(
                                        (side) => (
                                            <button
                                                key={side}
                                                type="button"
                                                onClick={() =>
                                                    form.setData(
                                                        'placement_side',
                                                        side,
                                                    )
                                                }
                                                className={`flex-1 rounded-md border px-3 py-2 text-sm capitalize ${
                                                    form.data.placement_side ===
                                                    side
                                                        ? 'border-primary bg-primary text-primary-foreground'
                                                        : 'border-input bg-transparent'
                                                }`}
                                            >
                                                {side}
                                            </button>
                                        ),
                                    )}
                                </div>
                                <InputError
                                    message={form.errors.placement_side}
                                />
                            </div>

                            {/* Member details */}
                            <div className="grid gap-2">
                                <Label htmlFor="name">Full Name</Label>
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="gender">Gender</Label>
                                <select
                                    id="gender"
                                    className="border-input bg-background rounded-md border px-3 py-2 text-sm"
                                    value={form.data.gender}
                                    onChange={(e) =>
                                        form.setData(
                                            'gender',
                                            e.target.value as
                                                | 'male'
                                                | 'female'
                                                | 'other'
                                                | '',
                                        )
                                    }
                                    required
                                >
                                    <option value="">Select gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <InputError message={form.errors.gender} />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        Email{' '}
                                        <span className="text-muted-foreground font-normal">
                                            (optional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(e) =>
                                            form.setData(
                                                'email',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <p className="text-muted-foreground text-xs">
                                        Your own email. Leave it empty if you
                                        have none.
                                    </p>
                                    <InputError message={form.errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="mobile">
                                        Mobile Number
                                    </Label>
                                    <Input
                                        id="mobile"
                                        value={form.data.mobile}
                                        onChange={(e) =>
                                            form.setData(
                                                'mobile',
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                        maxLength={10}
                                        placeholder="9876543210"
                                        required
                                    />
                                    <InputError message={form.errors.mobile} />
                                </div>
                            </div>

                            {/* Plan selection — T-211: Silver and Gold dropdowns */}
                            <PlanPicker
                                plans={plans}
                                value={form.data.membership_plan_id}
                                onChange={(id) => {
                                    form.setData('membership_plan_id', id);
                                    form.clearErrors('membership_plan_id');
                                }}
                                error={form.errors.membership_plan_id}
                            />

                            {/* T-251 — several IDs for this person, paid together */}
                            {id_limit > 1 && (
                                <IdCountField
                                    value={idCount}
                                    max={id_limit}
                                    amount={planAmount}
                                    onChange={changeIdCount}
                                    error={form.errors.id_count}
                                    placementNote="ID 1 goes at the side chosen above; the others are placed under ID 1 and sponsored by it. One login opens all of them."
                                />
                            )}

                            {/* Payment mode */}
                            <div className="grid gap-2">
                                <Label>Payment Mode</Label>
                                <PaymentModePicker
                                    options={paymentOptionsFor(
                                        payment_options,
                                        idCount,
                                    )}
                                    amount={
                                        planAmount === undefined
                                            ? undefined
                                            : Number(planAmount) * idCount
                                    }
                                    mode={form.data.payment_mode}
                                    onModeChange={(mode) => {
                                        form.setData('payment_mode', mode);
                                        form.clearErrors(
                                            'payment_mode',
                                            'upi_reference',
                                            'upi_screenshot',
                                        );
                                    }}
                                    upiReference={form.data.upi_reference}
                                    onUpiReferenceChange={(value) =>
                                        form.setData('upi_reference', value)
                                    }
                                    onUpiScreenshotChange={(file) =>
                                        form.setData('upi_screenshot', file)
                                    }
                                    errors={{
                                        mode: form.errors.payment_mode,
                                        upi_reference:
                                            form.errors.upi_reference,
                                        upi_screenshot:
                                            form.errors.upi_screenshot,
                                    }}
                                />
                            </div>

                            <FormErrorSummary errors={form.errors} />
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    sponsor.status !== 'valid'
                                }
                            >
                                {form.processing && <Spinner />}
                                Continue to Payment
                            </Button>
                            <SponsorRequiredHint status={sponsor.status} />
                            <p className="text-muted-foreground -mt-3 text-center text-xs">
                                By continuing you agree to the{' '}
                                <a
                                    href={terms.url()}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="underline underline-offset-2"
                                >
                                    Terms & Conditions
                                </a>
                                ,{' '}
                                <a
                                    href={privacy.url()}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="underline underline-offset-2"
                                >
                                    Privacy Policy
                                </a>{' '}
                                and{' '}
                                <a
                                    href={refund.url()}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="underline underline-offset-2"
                                >
                                    No-Refund Policy
                                </a>
                                .
                            </p>
                        </form>
                    </CardContent>
                </Card>

                <p className="text-muted-foreground text-center text-sm">
                    Already a member?{' '}
                    <TextLink href={memberLogin.url()}>Log in</TextLink>
                </p>
            </div>
        </>
    );
}
