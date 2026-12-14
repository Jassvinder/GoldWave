<?php

use App\Actions\Emi\MoveEmiDueDatesToFirstOfMonth;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * T-254 (DOMAIN_LOGIC.md §5 point 7, user decision 08-12-2026) — EMIs are now due on the 1st of each month and overdue
 * only after their month ends. Existing installments are moved to the new rule once, on the deploy that brings it.
 * On a fresh database there is nothing to move.
 */
return new class extends Migration
{
    public function up(): void
    {
        $result = app(MoveEmiDueDatesToFirstOfMonth::class)();

        Log::info('T-254: EMI due dates moved to the 1st of the month on deploy', $result);
    }

    public function down(): void
    {
        // The old day of the month is not kept, so the move is not reversed; released earnings stay released.
    }
};
