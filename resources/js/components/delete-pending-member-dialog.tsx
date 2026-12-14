import { useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordReconfirmField from '@/components/password-reconfirm-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy } from '@/routes/super-admin/members';

/** `MemberManagementController::show`'s `delete_pending` prop. */
export type DeletePendingOptions = {
    /** IDs in this request (a combined payment's IDs go together). */
    id_count: number;
    /** The person holds another ID, so their login stays. */
    keeps_login: boolean;
    /** Why it cannot be deleted now, or null. */
    blocker: string | null;
};

/**
 * DOMAIN_LOGIC.md §2.2a (T-256) — Super Admin or the company Admin deletes a not-yet-active ID at once, with its whole
 * request, instead of waiting for the monthly clean-up.
 */
export function DeletePendingMemberDialog({
    memberId,
    name,
    options,
}: {
    memberId: number;
    name: string | null;
    options: DeletePendingOptions;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ reason: '', confirm_password: '' });
    const many = options.id_count > 1;

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.delete(destroy.url(memberId), { preserveScroll: true });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);

                if (!value) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    <Trash2 />
                    Delete
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete pending ID</DialogTitle>
                    <DialogDescription>
                        {options.keeps_login
                            ? `This deletes the registration of ${name ?? 'this member'}: its pending payment and EMI schedule, and frees its place in the tree. Their login and other IDs stay.`
                            : `This deletes the registration of ${name ?? 'this member'}: its pending payment, EMI schedule and login, and frees its place in the tree.`}{' '}
                        This cannot be undone.
                    </DialogDescription>
                </DialogHeader>

                {many && (
                    <p className="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        This request has {options.id_count} IDs paid together.
                        All {options.id_count} are deleted together.
                    </p>
                )}

                {options.blocker ? (
                    <p className="bg-muted rounded-md px-3 py-2 text-sm">
                        {options.blocker}
                    </p>
                ) : (
                    <form onSubmit={submit} className="flex flex-col gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="delete-pending-reason">
                                Reason
                            </Label>
                            <textarea
                                id="delete-pending-reason"
                                value={form.data.reason}
                                onChange={(e) =>
                                    form.setData('reason', e.target.value)
                                }
                                placeholder="e.g. Duplicate entry, the person joined again"
                                maxLength={500}
                                rows={2}
                                required
                                className="border-input bg-background placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 w-full rounded-md border px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                            />
                            <InputError message={form.errors.reason} />
                        </div>

                        <PasswordReconfirmField
                            id="delete-pending-password"
                            value={form.data.confirm_password}
                            error={form.errors.confirm_password}
                            onChange={(value) =>
                                form.setData('confirm_password', value)
                            }
                        />

                        <InputError
                            message={
                                (form.errors as Record<string, string>).delete
                            }
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={form.processing}
                            >
                                {form.processing && <Spinner />}
                                Delete permanently
                            </Button>
                        </DialogFooter>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
