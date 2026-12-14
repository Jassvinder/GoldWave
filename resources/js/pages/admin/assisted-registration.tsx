import { Head, usePage, useForm } from '@inertiajs/react';
import {
    PaymentModePicker,
    type PaymentMode,
    type PaymentOptions,
} from '@/components/payment-mode-picker';
import { useState } from 'react';
import FormErrorSummary, {
    SponsorRequiredHint,
} from '@/components/form-error-summary';
import {
    COMBINED_MODES,
    IdCountField,
    paymentOptionsFor,
} from '@/components/id-count-field';
import InputError from '@/components/input-error';
import { PlanPicker } from '@/components/plan-picker';
import type { Plan } from '@/components/plan-picker';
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
import { store } from '@/routes/admin/assisted-registration';
import { validateSponsor } from '@/routes/registration';

type Props = {
    plans: Plan[];
    wallet_balance: number;
    payment_options: PaymentOptions;
    /** T-251 — most IDs the new person may get at once. */
    id_limit: number;
};

type SponsorState =
    | { status: 'idle' }
    | { status: 'checking' }
    | { status: 'valid'; name: string | null; customerId: string }
    | { status: 'invalid'; message: string };

/** DOMAIN_LOGIC.md §12.2(b) — T-153. Register a different, new member from your store; pay from the Store Wallet, optionally. */
export default function AdminAssistedRegistration({
    plans,
    wallet_balance,
    payment_options,
    id_limit,
}: Props) {
    const flash = usePage().props.flash as { status?: string } | undefined;
    const [sponsor, setSponsor] = useState<SponsorState>({ status: 'idle' });

    const form = useForm({
        sponsor_code: '',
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

    /** T-251 — several IDs are paid together by Cash or GPay/UPI only, never from the Store Wallet. */
    function changeIdCount(count: number) {
        form.setData((data) => ({
            ...data,
            id_count: count,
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
            <Head title="Register a New Member" />

            <div className="flex w-full flex-col gap-6 p-4">
                {flash?.status && (
                    <p className="text-muted-foreground text-sm">
                        {flash.status}
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl">
                            Register a New Member
                        </CardTitle>
                        <CardDescription>
                            This registration is for someone else joining
                            GoldWave — the sponsor still needs their own sponsor
                            code, same as the public join form. This store's
                            Wallet balance is ₹{wallet_balance.toFixed(2)} — you
                            may optionally pay their registration from it.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="sponsor_code">
                                    New Member&apos;s Sponsor Code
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
                                />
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

                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    New Member&apos;s Full Name
                                </Label>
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
                                        The new member&apos;s own email. Leave
                                        it empty if they have none.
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

                            <PlanPicker
                                plans={plans}
                                value={form.data.membership_plan_id}
                                onChange={(id) => {
                                    form.setData('membership_plan_id', id);
                                    form.clearErrors('membership_plan_id');
                                }}
                                error={form.errors.membership_plan_id}
                            />

                            {id_limit > 1 && (
                                <IdCountField
                                    value={idCount}
                                    max={id_limit}
                                    amount={planAmount}
                                    onChange={changeIdCount}
                                    error={form.errors.id_count}
                                    placementNote="ID 1 goes at the side chosen above under the sponsor; the others are placed under ID 1 and sponsored by it. The new person logs in once and switches between them."
                                />
                            )}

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
                                    walletLabel="Store Wallet"
                                    walletNote={
                                        <p className="text-muted-foreground text-sm">
                                            The registration amount will be
                                            deducted from this store's Wallet
                                            balance (₹
                                            {wallet_balance.toFixed(2)}{' '}
                                            available) and the new member is
                                            activated immediately.
                                        </p>
                                    }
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
                                Register
                            </Button>
                            <SponsorRequiredHint status={sponsor.status} />
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
