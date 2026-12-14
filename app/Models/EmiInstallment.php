<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $due_date
 * @property-read EmiSchedule|null $emiSchedule
 * @property-read Payment|null $payment
 */
class EmiInstallment extends Model
{
    protected $fillable = [
        'emi_schedule_id',
        'installment_no',
        'due_date',
        'amount',
        'status',
        'payment_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * T-254 (DOMAIN_LOGIC.md §5 point 7) — every EMI is due on the 1st of its month: the anchor's month (activation,
     * approval or assignment), plus `$monthsAfter` months. The one place every schedule takes its due dates from.
     */
    public static function dueDateFor(CarbonInterface $anchor, int $monthsAfter): Carbon
    {
        return Carbon::parse($anchor)->startOfMonth()->addMonthsNoOverflow($monthsAfter);
    }

    /** T-254 — an EMI unpaid when its month ends is overdue from the 1st of the next month. */
    public static function overdueFrom(CarbonInterface $dueDate): Carbon
    {
        return Carbon::parse($dueDate)->startOfMonth()->addMonthNoOverflow();
    }

    /** T-254 — the status of a not-yet-paid EMI on `$today`: `upcoming` before its 1st, `due` in its month, then `overdue`. */
    public static function unpaidStatusOn(CarbonInterface $dueDate, CarbonInterface $today): string
    {
        $day = Carbon::parse($today)->startOfDay();

        return match (true) {
            $day->gte(self::overdueFrom($dueDate)) => 'overdue',
            $day->gte(Carbon::parse($dueDate)->startOfDay()) => 'due',
            default => 'upcoming',
        };
    }

    /** @return BelongsTo<EmiSchedule, $this> */
    public function emiSchedule(): BelongsTo
    {
        return $this->belongsTo(EmiSchedule::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
