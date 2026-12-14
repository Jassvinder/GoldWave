# Verification Guide

## Status

- Status: Active — commands verified against the scaffold; business-rule acceptance scenarios below are written and worked by hand (10-09-2026) but not yet automated as Pest tests (that happens per feature task, see `Docs/TASKS.md` T-020, using these exact fixtures).
- Last verified: 10-09-2026 (commands run successfully against a fresh scaffold; acceptance-scenario numbers hand-verified against `Docs/DOMAIN_LOGIC.md`'s rates)
- Test owner / CI source: [TBD — no CI configured yet]

## Commands

| Purpose                       | Command                      | When to run                                                       | Expected result                                                           |
| ----------------------------- | ---------------------------- | ----------------------------------------------------------------- | ------------------------------------------------------------------------- |
| Run backend test suite        | `php artisan test`           | Before every commit that touches `app/`, `routes/`, `database/`   | All tests pass (Pest, run via PHPUnit runner)                             |
| Build frontend for production | `npm run build`              | Before every commit that touches `resources/js`, or before deploy | Vite build completes without errors                                       |
| Run frontend dev server       | `npm run dev`                | During frontend development                                       | Vite dev server starts, HMR works                                         |
| Run backend dev server        | `php artisan serve`          | During backend development / manual QA                            | Serves on `http://127.0.0.1:8000`, returns HTTP 200 on `/` and `/login`   |
| Run DB migrations             | `php artisan migrate`        | After pulling new migrations                                      | Migrations apply cleanly against the local `goldwave` PostgreSQL database |
| Type-check frontend           | `npm run types:check`        | Before committing TS/TSX changes                                  | No TypeScript errors                                                      |
| Lint/format check (frontend)  | `npm run check`              | Before committing frontend changes                                | No lint errors (`npm run check:fix` to auto-fix)                          |
| Lint/format (backend)         | `vendor/bin/pint`            | Before committing PHP changes                                     | No style violations (Laravel Pint)                                        |
| Static analysis (backend)     | `vendor/bin/phpstan analyse` | Before committing PHP changes                                     | No new static-analysis errors (Larastan)                                  |

**`gw.cmd` shortcut (28-09-2026, user-requested):** on this dev machine Windows Smart App Control blocks `pnpm.exe` (pnpm 12 ships a native, unsigned exe), so `pnpm run …` fails with "An Application Control policy has blocked this file". `gw.cmd` in the project root runs the same tools directly and needs no pnpm. From the project root in PowerShell, run `.\gw build` (= `pnpm run build`), `.\gw dev`, `.\gw types` (= `types:check`), `.\gw check [files]` (= `check:fix`; pass file paths to avoid reformatting the whole project), `.\gw front` (types then build), `.\gw test [filter]`, `.\gw php` (Pint on changed files + Larastan), or `.\gw all` (types, Pint, Larastan, tests, build). Run `.\gw` alone to see this list.

**Running period jobs on demand (T-177, 29-09-2026, user-requested):** the scheduler fires Pair/Reward only on the month's last day at 23:30, and draw grouping and the draw only on the 15th. To test them without waiting, run `php artisan jobs:month-end`, which runs the Pair/Reward evaluation and then Draw Group generation, and prints the milestones paid and the groups formed. Run `php artisan jobs:draw` for the Monthly Draw. These dispatch the same Jobs the scheduler uses. Both are idempotent: a milestone is never paid twice and a member is never grouped twice. **Each `jobs:draw` run draws the next cycle month** of every active group, even within the same calendar month. A month without its own prize uses the Silver/Gold default from Draw Settings (30-09-2026), so no group is skipped for want of a prize. Run it once per simulated month. The scheduled 15th job itself draws a group at most once per calendar month. Any single scheduled job can also be run immediately with `php artisan schedule:test` (it asks which one). Queued jobs dispatched that way need `queue:work` running. **Adding test entries (30-09-2026):** `php artisan test:entries "GWL01:left,PREV:right"` registers members through the real flow (RegisterMember + cash approval, Plan E by default, `--plan=` to change it). `PREV` means the entry added just before it in the same run. Each member is named after its own Customer ID (GWL17 = "Test Member 17"), never after a member count. A count-based temp script had shifted every name by one from GWL16 onward, once a company placeholder row was added. The command refuses to run in production. **Many entries at once (T-218, 13-10-2026):** `test:entries-file` (a CSV file) and `test:entries-bulk` (one sponsor, one side). Full steps, local and on the live server: `Docs/TEST_ENTRIES_GUIDE.md`. **Held Level Income (T-186, 30-09-2026):** `php artisan level-income:release-held` releases every `held` Level Income row whose beneficiary now has the level's qualified directs, and prints the amount per member. It is idempotent. The same release already runs on every confirmed payment and every rule-version publish, so this command is mainly needed after the T-186 migration or for a manual check. **Deep Pair entries (T-187, 01-10-2026):** `php artisan pair-entries:backfill-deep` creates the Pair entries that joinings more than 500 levels deep missed under the old depth cap. It is idempotent and prints the entries created per upline.

**Background processes for local manual testing (T-158, 28-09-2026):** `.\gw queue` (`queue:work`) and `.\gw schedule` (`schedule:work`) each keep running in their own terminal. With no queue worker, every queued job waits in the `jobs` table forever. That includes report exports, which stay "pending", queued notifications and broadcasts. This is how two Super Admin report requests got stuck on 28-09-2026. Production needs the same two processes (`Docs/DEPLOYMENT.md`).

Do not fabricate commands. This table is verified against the actual scaffolded project (Laravel 13 + React starter kit + Pest + Pint + Larastan). Update it if any tooling changes.

## Risk-based Coverage

This project is financial/compensation-heavy; the areas below carry the highest correctness risk per `DOMAIN_LOGIC.md` and must get dedicated automated coverage once the codebase exists — not just manual spot-checks.

| Change area                                                                   | Minimum verification                                                                                                                     | Regression focus                                                                                  |
| ----------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Level Income calculation (`DOMAIN_LOGIC.md` §6)                               | Unit test the 12-level Sponsor/Direct chain resolution and rate application against known fixtures                                       | Never falls back to Binary Position chain; correct rounding; correct skipped-beneficiary handling |
| Pair/Reward consumption (`DOMAIN_LOGIC.md` §7)                                | Unit test incremental consumption across multiple milestones in one evaluation, plus carry-forward                                       | Consumed entries are never reused; milestone table stays in sync with Super Admin config          |
| Binary placement algorithm (`DOMAIN_LOGIC.md` §4.3)                           | Unit test occupied-side traversal at varying depths, both Left and Right                                                                 | Member always lands on the side they selected, never the opposite side                            |
| Payment webhook idempotency (`DOMAIN_LOGIC.md` §10.2, §19)                    | Integration test duplicate/retried webhook calls                                                                                         | No duplicate joining, income, or ledger entries on retry                                          |
| Draw execution (`DOMAIN_LOGIC.md` §8)                                         | Integration test group generation cutoff, sequential execution, winner removal from future draws, upline benefit threshold (≥10 directs) | Idempotent group generation and execution; no double winners                                      |
| Store Wallet deduction (`DOMAIN_LOGIC.md` §16.1)                              | Integration test concurrent deduction attempts against a low balance                                                                     | Atomic deduction; insufficient balance always blocks; no duplicate deduction on retry             |
| Purchase/Repurchase Income duplicate-beneficiary rule (`DOMAIN_LOGIC.md` §15) | Unit test a Sponsor who also appears deeper in the chain                                                                                 | Sponsor receives only the 1% benefit, never a second smaller payout                               |
| Payout processing (`DOMAIN_LOGIC.md` §11)                                     | Integration test approval → processed and approval → failed paths                                                                        | Failed payout never leaves a permanent debit; wallet hold released correctly                      |
| Scheduled jobs generally (`DOMAIN_LOGIC.md` §19)                              | Re-run each job twice with the same trigger data                                                                                         | No duplicate financial side effects on re-run                                                     |

## Business-Rule Acceptance Scenarios (Given/When/Then, worked examples)

These are the concrete numeric acceptance tests every compensation Action (`Docs/ARCHITECTURE.md`) must satisfy, written **before** any calculation code, so implementation has real fixtures to code against instead of the source's abstract percentages. Each one should become an actual Pest test with these exact numbers once the relevant task starts. Amounts are illustrative fixtures for testing, not business defaults, unless stated otherwise.

### 1. Level Income — full 12-level chain

**Given** a Sponsor/Direct chain A→B→C→D→E→F→G→H→I→J→K→L (A is the paying member's direct Sponsor, L is 12 levels up) and the active rule version's `level_income_rates` = `{1:5, 2:2, 3:1, 4-8:1, 9-12:0.5}` (percent; Level 3 is 1% since 29-09-2026, it was 2%).
**When** the paying member makes a confirmed ₹5,000 payment (one-time or EMI installment — same formula either way).
**Then** exactly 12 `income_ledger_calculations` rows (type=`level_income`) are created:

| Level | Beneficiary   | Rate      | Amount   |
| ----- | ------------- | --------- | -------- |
| 1     | A             | 5%        | ₹250     |
| 2     | B             | 2%        | ₹100     |
| 3     | C             | 1%        | ₹50      |
| 4–8   | D, E, F, G, H | 1% each   | ₹50 each |
| 9–12  | I, J, K, L    | 0.5% each | ₹25 each |

Total distributed: ₹750 (15% of ₹5,000). **Edge case:** if the chain is shorter than 12 (e.g. only 5 sponsors exist above the payer), levels 6–12 get an `eligibility_status = skipped` row with a reason, not a silently missing row (`skip_reason = chain_too_short`, `beneficiary_member_id = null` — resolved 13-09-2026, `DOMAIN_LOGIC.md` §21, since no member exists at that level to attach). **Edge case:** if a resolved beneficiary's own `members.status` is anything other than `active` (e.g. `cancelled`), that level is likewise `skipped` with `skip_reason = upline_inactive`, `beneficiary_member_id` still recorded (unlike the chain-too-short case) — reuses the same Active/not-Active definition already settled for sponsor-inactive-at-registration, not a new rule (resolved 13-09-2026, `DOMAIN_LOGIC.md` §21).

### 2. Pair/Reward — incremental consumption crossing a milestone, with carry-forward

**Given** milestone 1 needs 5L/5R for ₹500, milestone 2 needs 50L/50R for ₹5,000, and a member currently has 3 unused Left and 3 unused Right pair entries (milestone 1 not yet reached).
**When** 50 new eligible Left entries and 50 new eligible Right entries arrive in the same monthly evaluation (unused pool becomes 53L/53R).
**Then** milestone 1 is evaluated first: consume 5L+5R → create one `pair_reward_transactions` row (milestone_no=1, reward=₹500) → 48L/48R remain unused. Milestone 2 is evaluated next: 48 < 50, not reached this cycle → the 48L/48R **carry forward** unconsumed (no reward, no error).
**When** (next month) 5 more Left and 5 more Right arrive (unused pool becomes 53L/53R again).
**Then** milestone 2 now succeeds: consume 50L+50R → create one row (milestone_no=2, reward=₹5,000) → 3L/3R remain, carried forward again. **Invariant to test:** the 5L/5R consumed for milestone 1 are marked `status=consumed, consumed_for_milestone_no=1` and must never be selected again by any later evaluation.

**Beneficiary-chain regression to test (resolved 13-09-2026, `DOMAIN_LOGIC.md` §7's Pair/Reward Beneficiary Chain Rule):** given a Binary Position chain P1(direct placement parent)→P2→P3 above a newly-eligible member N, where N sits on P1's Right leg, P1 is itself on P2's Left leg, and P2 is on P3's Right leg — when N's joining becomes eligible, exactly 3 `pair_entries` rows are created: P1 gets one **Right** entry (N is directly on P1's right), P2 gets one **Left** entry (P1's whole subtree, including N, sits on P2's left), and P3 gets one **Right** entry (P2's whole subtree sits on P3's right) — a team-size count all the way up, not just crediting P1.

### 3. Income Booster — qualify once, pay for the level's full duration regardless of later drop-off (RESOLVED 12-09-2026: duration 3→6 months, concurrency confirmed; Level 1 → 12 months 29-09-2026, T-180)

**Given** Booster Level 1 requires 10 directs + 500 binary team size (split 250 Left / 250 Right, `DOMAIN_LOGIC.md` §9) for ₹5,000/month × 12 months (T-180; was 6), and a member reaches 12 directs and 520 team size (260L/260R) in month 1 (Level 2's 20-directs/1,500-team threshold is not met, so Level 1 is the only level qualifying so far).
**When** the qualification is evaluated.
**Then** one `booster_qualifications` row (level_no=1) is created, and exactly 12 `booster_payout_schedules` rows are created (month_no 1–12, ₹5,000 each, total ₹60,000).
**When** the member's direct count later drops back to 4 in month 2 (before month 2's payout runs).
**Then** month 2's ₹5,000 is still paid — qualification is a one-time gate, not a maintained condition (`DOMAIN_LOGIC.md` §9).
**When**, instead, the same member newly crosses the Level 2 threshold (20 directs, 1,500 team split 750L/750R) in month 2 while the Level 1 schedule (months 1–12) is still running.
**Then** a **second, independent** `booster_qualifications` row (level_no=2) is created, with its own 6 `booster_payout_schedules` rows (month_no 2–7, ₹20,000 each, total ₹1,20,000) running **concurrently** alongside the still-active Level-1 schedule — neither schedule is cancelled or merged (`DOMAIN_LOGIC.md` §9.1 concurrency rule, resolved via direct user confirmation 12-09-2026). **Regression to test:** in the same month where both schedules are active, the member's wallet ledger must show two separate booster credit entries (₹5,000 from Level 1 + ₹20,000 from Level 2 = ₹25,000 that month), not one merged/overwritten entry.
**Given** instead a member has 12 directs and a 490 Left / 10 Right binary team (500 total, the correct combined total for Level 1).
**Then** the member does **not** qualify for Level 1 — the split is enforced independently, not just the combined total (`DOMAIN_LOGIC.md` §21 T-011 pre-coding pass, user-confirmed). No `booster_qualifications` row is created until both legs independently reach at least 250.

### 4. Purchase/Repurchase Upline Income — full chain with the duplicate-beneficiary guard

**Given** member P's Sponsor chain is A(L1, direct sponsor)→B(L2)→C(L3)→D(L4)→E(L5)→F(L6)→G(L7)→H(L8)→I(L9)→J(L10)→K(L11)→L(L12), and the sale is **gold** at the Gold defaults since 29-09-2026: self 2%, L1 1%, L2 1%, L3–6 0.5% each, L7–12 0.25% each.
**When** P makes a confirmed ₹10,000 store purchase.
**Then**: P receives ₹200 (2%); A receives ₹100 (1%); B receives ₹100 (1%); C–F receive ₹50 each (0.5%); G–L receive ₹25 each (0.25%). Total distributed: ₹750 (7.5% of the sale — 2% self + 5.5% upline). A **silver** sale of ₹10,000 at the Silver defaults (5% / 2% / 1% × 5 / 0.5% × 6) would pay P ₹500, A ₹200, B–F ₹100 each and G–L ₹50 each: ₹1,500 in total (15%). **Regression to test:** because a Sponsor/Direct chain is a strict ancestor path (see the clarification in `DOMAIN_LOGIC.md` §15/§21), no member can structurally appear twice in this list — the duplicate-beneficiary guard should never actually trigger in a correct chain walk; write a test asserting it stays inert (12 distinct beneficiaries, no member repeated) rather than trying to force a duplicate that shouldn't be reachable.

### 5. Store Profit Distribution — owner + 3 levels (RESOLVED 12-09-2026: co-application with scenario 4 confirmed)

**Given** a confirmed store sale with distributable amount ₹50,000, and rates Owner 2%, Sponsor/Direct L1 0.5%, L2 0.25%, L3 0.25%.
**When** the sale is confirmed.
**Then** 4 `store_profit_distributions` rows: Store Owner ₹1,000, L1 ₹250, L2 ₹125, L3 ₹125 — total ₹1,500 (3% of the sale).
**When**, additionally, this same sale is a **member's own jewellery purchase** (scenario 2 of the 3 resolved store-sale scenarios, `DOMAIN_LOGIC.md` §16.4) rather than a walk-in/non-member sale.
**Then** scenario 4's Purchase/Repurchase Upline Income (2% self / 1% direct Sponsor / 0.5% L2–6 / 0.25% L7–12) **also fires on this same transaction**, in addition to the 4 Store Profit Distribution rows above — the two ledgers are independent and both are created; this is no longer blocked on client confirmation (`DOMAIN_LOGIC.md` §21). **Regression to test:** a walk-in/non-member sale (no purchasing member) creates only the 4 `store_profit_distributions` rows and zero `income_ledger_calculations` rows — assert both shapes, not just the combined case.
**SUPERSEDED 28-09-2026 (T-170, user decision):** a walk-in sale now also creates **one** `income_ledger_calculations` row (`purchase_repurchase`, `level_no` null). It pays the **Store Owner** the whole Purchase/Repurchase percentage that a member purchaser's chain would have shared: self + L1…L12 of that metal's rates (Gold 7.5% / Silver 15% with the 29-09-2026 defaults), on the sale's income base. For the ₹50,000 gold sale above, the Store Owner therefore gets ₹1,000 (Store Profit) + **₹3,750** (walk-in income) in their member wallet. The wallet line reads "Walk-in store sale income — <store> sale #N" so the history shows it came from the store. A store whose owner is not a network member gets no walk-in income row (same as Store Profit). A member purchase is unchanged (scenario 4).

### 6. Monthly Draw — grouping, execution, upline benefit threshold

**Given** a configured group size of 200 and exactly 250 members who are currently Draw-eligible (active, not an unassigned dummy, and meeting `DOMAIN_LOGIC.md` §8.7's completed-EMI threshold for their plan) and not yet in any draw group, ordered by `members.id`.
**When** grouping runs.
**Then** exactly **one** `draw_groups` row is created (`size=200`) with the 200 lowest-id eligible members as its frozen `draw_group_members` roster; the remaining 50 stay ungrouped. **When** grouping runs again immediately after with no new eligible members added, **then** nothing changes — no second group, no duplicate roster rows (idempotent). **When**, later, 150 more members become newly eligible (50 leftover + 150 new = 200), **then** exactly one more group forms from precisely those 200 — the earlier 50 are not re-ordered or split across groups.
**Given** a member on Plan A (₹1,000×20, requires 6 completed EMIs for Draw eligibility per §8.7) who has only 3 completed installments, and a separate unassigned company-dummy member.
**Then** neither is included in any group's roster — the EMI member because the threshold isn't met yet (they become eligible once installment 6 confirms, joining a _future_ grouping batch, never retroactively added to an already-formed group), the dummy because §14.2 point 5 excludes unassigned dummies from all compensation.

**Given** a group's month 1 execution has already run (a winner recorded, that member's `draw_group_members.is_winner_removed=true`) and that group/month's `draw_group_month_configs` row exists.
**When** month 2's execution runs for the same group.
**Then** a new `draw_executions` row is created for `cycle_month_no=2`, selecting from the 199 remaining (not-yet-removed) members — the month-1 winner can never be selected again for this group. **When** month 2's execution is run a second time by mistake (e.g. a retried scheduled job), **then** nothing changes — the existing `(draw_group_id, cycle_month_no)` row is left alone, no second winner is created for the same month (idempotent, §8.6).
**Given** instead the group/month's `draw_group_month_configs` row has not been configured yet (Super Admin hasn't set that month's Prize Name/Value).
**Then** execution is skipped for that group this run — no `draw_executions` row is created, no prize value is invented, and other groups whose month _is_ configured still execute normally in the same run.
**Given** a group on its 20th and final cycle month.
**When** that month's execution completes.
**Then** the `draw_groups.status` becomes `completed`, and no further executions are ever attempted for that group.

**Given** a draw group executes and selects winner W, whose direct Sponsor S currently has 12 Direct Members.
**When** the upline benefit is evaluated.
**Then** the same `draw_executions` row records `upline_benefit_member_id = S.id` — S receives the same prize item/value as W (threshold is "at least 10", so exactly 10 also qualifies — test the boundary at exactly 10, not just above it).
**Given** instead S has 9 Direct Members.
**Then** `upline_benefit_member_id` stays null on that row — no upline benefit — and W still receives their own prize; the draw does not fail or block on a missing upline beneficiary.

### 7. Payout — request, hold, processing, TDS deduction, reject/cancel, bulk (illustrative rates; real defaults are min ₹500 / TDS 0% / fee 0% until Super Admin configures otherwise)

**Given** a member has a wallet balance of ₹12,000 and no existing hold, and the configured minimum payout request is ₹500.
**When** the member submits a payout request for ₹10,000 against a verified bank detail.
**Then** a `payout_requests` row is created with `status=pending`, `requested_amount=10000`; a `wallet_ledger_entries` hold row is created (`entry_type=debit`, `status=pending`, `amount=10000`) and linked via `hold_ledger_entry_id`; `wallet_balance` stays ₹12,000 but `wallet_hold_amount` becomes ₹10,000, so `availableBalance()` is now ₹2,000.
**Given** instead the member requests ₹100 (below the ₹500 minimum).
**Then** the request is rejected at validation — no `payout_requests` row, no hold — with a clear minimum-amount error.
**Given** instead the member's available balance (`wallet_balance − wallet_hold_amount`) is only ₹8,000.
**Then** a ₹10,000 request is rejected at validation for insufficient balance — no row, no hold.

**Given** the ₹10,000 pending request above and, purely for this test, a configured TDS rate of 5% and processing fee of 1% (not real business defaults — see `DOMAIN_LOGIC.md` §11, current defaults are both 0%).
**When** Super Admin processes the payout via Bank Transfer with reference `UTR12345`.
**Then** a `payout_transactions` row is created with `amount_snapshot=10000`, `tds_amount=500`, `processing_fee=100`, `method=bank_transfer`, `reference=UTR12345`, `status=processed`; the beneficiary net transfer is ₹9,400 (10000 − 500 − 100); the hold is confirmed (`wallet_balance` becomes ₹2,000, `wallet_hold_amount` returns to ₹0); the `payout_requests` row becomes `status=processed`. **Also test:** at the real defaults (TDS=0%, fee=0%), `tds_amount=0`, `processing_fee=0`, and the net transfer equals the full requested amount exactly (no off-by-rounding).

**Given** a different ₹3,000 pending request (hold already placed, balance otherwise ₹5,000 available).
**When** Super Admin rejects the request.
**Then** `payout_requests.status` becomes `rejected`, the hold is released (`wallet_hold_amount` decreases by ₹3,000, `wallet_balance` unchanged), and **no** `payout_transactions` row is created. **Also test:** the identical hold-release/no-transaction-row shape when Super Admin cancels a pending request instead (`status=cancelled`) — reject and cancel differ only in the resulting status, never in the wallet effect.
**Given** a request that has already reached `status=processed`.
**When** Reject or Cancel is attempted against it.
**Then** it is refused — a terminal request can never be rejected/cancelled/reprocessed (§11.2 point 10, confirmed payouts are final).

**Given** 3 separate members each have one pending, approved-for-payment request (₹2,000, ₹3,500, ₹1,200).
**When** Super Admin processes all 3 together as one bulk/batch Bank Transfer submission.
**Then** 3 separate `payout_transactions` rows are created, each with its own `amount_snapshot`/`reference`/`status`/audit trail, but all sharing the same `batch_reference`; each member's own hold is confirmed independently. **Regression to test:** if one request's underlying hold was already released (e.g. concurrently rejected) before the batch runs, that one request is skipped/fails without rolling back or blocking the other 2 in the same batch.

**Given** a pending request whose payment attempt is later reported as failed (e.g. a bounced bank transfer, reference `UTR99999`).
**When** Super Admin marks it failed.
**Then** a `payout_transactions` row is still created for the audit trail (`method=bank_transfer`, `reference=UTR99999`, `status=failed`), but the hold is **released, not confirmed** — `wallet_balance` is unchanged and `wallet_hold_amount` drops back to ₹0, so the member's balance stays consistent and no permanent debit is created (§11.2 point 7); `payout_requests.status` becomes `failed`.

### 8. EMI Pair-Qualification threshold — one eligible joining, not one per installment

**Given** a member on the ₹1,000×20 plan (requires a minimum of 6 completed EMIs before Pair/Reward eligibility, `DOMAIN_LOGIC.md` §7.3).
**When** EMI installments 1 through 5 are each confirmed.
**Then** each triggers its own Level Income calculation (scenario 1 applies to every installment independently) but creates **zero** `pair_entries` rows — the member is not yet a "full eligible joining" for pairing purposes.
**When** EMI installment 6 is confirmed.
**Then** exactly **one** `pair_entries` row is created (on whichever side — Left or Right — the member is placed), not six. **Regression to test:** installments 7–20 continue generating Level Income only, never additional pair entries for the same joining.
**Given** instead a member on Plan D (₹10,000×10, requires a minimum of 1 completed EMI before Pair/Reward eligibility — RESOLVED 12-09-2026, `DOMAIN_LOGIC.md` §7.3).
**Then** the very first confirmed EMI installment already creates exactly **one** `pair_entries` row — unlike Plan A, there is no multi-installment wait; do not hard-code a "requires more than 1" assumption into the eligibility check.

### 9. Binary Placement — occupied-side traversal, and Sponsor/Placement divergence

**Given** Sponsor S's Left position is occupied by L1, whose own Left is occupied by L2, whose Left is empty; S's Right is empty.
**When** a new member N registers under S's invite code and selects **Left**.
**Then** N is placed at L2's Left (`placement_parent_id = L2.id`, `placement_side = left`), because the traversal walks Left→Left→Left until the first empty slot — **never** falls over to the empty Right slot at S just because it's closer.
**Given** S has personally sponsored 3 different people (X, Y, Z), all of whom individually chose "Left" at their own registration.
**Then** all 3 have `sponsor_id = S.id` (Sponsor/Direct is unaffected by depth), but their `placement_parent_id` values are 3 different nodes progressively deeper down the Left subtree — demonstrating Sponsor/Direct and Binary Position diverging exactly as `DOMAIN_LOGIC.md` §0/§4 requires.
**Given** instead Sponsor S's own member account is currently **not Active** — for any reason, e.g. S's own EMI payment is pending, or Super Admin suspended S (RESOLVED 12-09-2026, `DOMAIN_LOGIC.md` §2.1).
**When** a new member attempts to register using S's invite/sponsor code.
**Then** the code is rejected as invalid — registration is blocked at the same validation step as a genuinely wrong/non-existent code, with the same error presentation; no placement or Customer ID is created. **Regression to test:** once S's own account becomes Active again, the identical code must succeed for a subsequent registration attempt — the check re-evaluates S's live status each time, it is not a one-time/cached flag.

### 10. EMI Rate Booking — Current Rate Booking formula and Future Rate Booking commitment (NEW 12-09-2026 — client spec v2.0)

**CHANGED 20-09-2026 (T-116):** registration no longer asks for a rate-booking method — every EMI plan registers on Future Rate (the "Given instead … Future Rate Booking" block below is now the only registration outcome). The Current Rate formula below is exercised through `CalculateEmiRateBooking` with **zero EMIs paid** (the whole-schedule case, a formula fixture) and, for real members, through the post-registration switch in **scenario 21**.

**Given** the Current Rate formula is evaluated for Plan A (₹1,000/month × 20 months, 100gm Silver) with nothing paid, and the current silver rate is ₹3,500/tola (100gm = 10 tola).
**When** the EMI amount is calculated.
**Then** Total Current-Rate Jewellery Value = 10 tola × ₹3,500 = ₹35,000; Maintenance Cost = 1% of ₹35,000 = ₹350; EMI Amount = (₹35,000 ÷ 20) + ₹350 = ₹1,750 + ₹350 = **₹2,100/month**, and all 20 `emi_installments` rows are created at ₹2,100 each (total ₹42,000 over the schedule) — not the plan's headline ₹1,000/month, which only applies to Future Rate Booking. The rate used (₹3,500/tola) and the fixed weight (100gm) must be snapshotted on the `emi_schedules` row so this calculation is reproducible even if the silver rate changes next month.
**Given** instead the same member selects **Future Rate Booking**.
**Then** the EMI Amount is simply the plan's base amount, ₹1,000/month for 20 months (no maintenance cost added); Future Jewellery Commitment = ₹1,000 × 20 = ₹20,000; at final EMI completion/delivery, the member receives Silver Jewellery worth ₹20,000 **at whichever silver rate is applicable on the delivery date** — if the rate has moved since booking, the delivered weight is not fixed at 100gm the way Current Rate Booking's is. **Regression to test:** switching the example to Plan D (₹10,000/month × 10 months, 10gm Gold) must use the same two formulas — do not special-case Plan A's numbers into the calculation code. **Note:** the Plan D Pair/Reward completed-EMI count is unrelated to this rate-booking calculation — it defaults to **1** completed EMI (RESOLVED 12-09-2026, `DOMAIN_LOGIC.md` §7.3/§21) — do not conflate the two when writing Plan D fixtures.

### 11. Login & Authentication — pre-activation block, dual login methods, OTP-gated password reset (NEW 12-09-2026 — user-confirmed, no source spec existed for this)

**Given** a member has just submitted registration with a Cash payment mode and is awaiting Super Admin confirmation (`DOMAIN_LOGIC.md` §3.1 step 8 — not yet activated).
**When** they attempt to log in with their registered mobile number, via either OTP or Customer-ID+password.
**Then** login is refused for both methods — login is only possible after activation (§2.2), and this member has no Customer ID yet at all.
**Given** the same member's Cash payment is now confirmed and Super Admin activates them, generating Customer ID `GWL045`.
**When** the member requests an OTP using their registered **mobile number**.
**Then** an OTP is sent via SMS; entering the correct OTP logs them in. **Regression to test:** requesting the OTP via their registered **email** instead must also work — both identifiers are valid, not just mobile.
**When**, instead, the member attempts to log in with User ID `GWL045` and password `GWL045` (i.e. the untouched initial default — RESOLVED 12-09-2026, password defaults to the Customer ID itself).
**Then** login succeeds — this is the expected, deliberate initial state, not a bug to "fix" by rejecting it.
**When** the member later wants to change that password.
**Then** the only path is: authenticate via OTP first (mobile or email), then set the new password from within that OTP-authenticated session — there is no separate "forgot password" flow that skips OTP verification. **Regression to test:** attempting a password-reset request without a valid OTP session must be rejected, even if the member supplies their current (default) password correctly elsewhere.

### 12. EMI installment schedule generation — due-date cadence and overdue transition (NEW 13-09-2026 — user-confirmed, no source spec existed for this)

**Given** a member activates a Plan A membership (20 installments) on **17-02-2026**, Future Rate (registration always is, T-116), EMI amount ₹1,000/month.
**When** the EMI schedule is generated.
> **Changed 08-12-2026 (T-254):** due dates are now the 1st of each month and an EMI is overdue only after its month ends. The numbers below are the updated ones; see also scenario 55.

**Then** exactly 20 `emi_installments` rows are created with `due_date` on the 1st of each month: installment 1 = 01-02-2026 (paid by the registration), installment 2 = 01-03-2026, installment 3 = 01-04-2026, … installment 20 = 01-09-2027.
**Given** installment 3 (due 01-04-2026) is unpaid.
**When** the EMI Due Processor runs on 01-04-2026 (the due date itself), and again on 30-04-2026.
**Then** installment 3's status is `due` (not yet `overdue`).
**When** the processor runs on 01-05-2026 (its month has ended), still unpaid.
**Then** installment 3's status becomes `overdue`, while installment 4 (due 01-05-2026) becomes `due`, unaffected by installment 3's lateness. **Regression to test:** paying installment 3 late (after it reached `overdue`) marks only that row `paid` and does **not** shift installment 4's due date (01-05-2026 stays fixed — the schedule never drifts based on actual payment timing).

### 13. Profile Pending Fields (one-time) + Change Request workflow (NEW 13-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-012)

**Given** a newly-activated member has never submitted their Pending Fields.
**When** they submit PAN `ABCDE1234F`, Aadhaar `123456789012`, a profile photo, address, and bank details (holder name, account number, IFSC, bank name, a passbook/cheque proof image) all together in one submission.
**Then** `members.pan_card`/`aadhaar_card`/`profile_photo_path`/`address` are set, `members.pending_fields_submitted_at` is set to the submission time, and exactly one `member_bank_details` row is created for the member with `verified_at = null` (not yet Super-Admin-verified — payout cannot be requested against it yet, DOMAIN_LOGIC.md §11.2 point 8).
**When** the same member attempts to submit the Pending Fields form again with different values.
**Then** the submission is rejected — fields are locked after the first successful submission, no columns change.
**Given** a PAN of `INVALID123` (wrong format) or an Aadhaar of `12345` (wrong length).
**Then** the submission is rejected at validation before anything is saved — no partial submission (e.g. photo/address saved but PAN rejected).

**Given** the member's `member_bank_details` row above, still unverified.
**When** Super Admin verifies it.
**Then** `verified_by`/`verified_at` are set — the member can now successfully submit a payout request against it (DOMAIN_LOGIC.md §11.1, Docs/TEST.md scenario 7).

**Given** the member's PAN is already locked (submitted above).
**When** the member submits a Change Request for `pan_card` with reason "typo in original submission" and new value `ZYXWV9876G`.
**Then** a `profile_change_requests` row is created: `field_name=pan_card`, `old_value=ABCDE1234F` (the live value snapshotted at request time), `new_value=ZYXWV9876G`, `status=pending`. `members.pan_card` is **unchanged** until Super Admin acts.
**When** the member attempts to submit a second Change Request for `pan_card` while the first is still `pending`.
**Then** it is rejected — one in-flight request per field at a time.
**When** Super Admin approves the pending request.
**Then** `members.pan_card` becomes `ZYXWV9876G`, the request row becomes `status=approved` with `reviewed_by`/`reviewed_at` set, and a database notification is created for the member. **Regression to test:** rejecting a different pending request instead leaves the underlying field completely unchanged, sets `status=rejected` with a `rejection_reason`, and still notifies the member.

**Given** the member's already-verified `member_bank_details` row (from above).
**When** the member submits and Super Admin approves a Change Request for `bank_details` (new account number).
**Then** the existing `member_bank_details` row's fields are updated in place (not a second row created) **and its `verified_at` is reset to null** — a changed beneficiary account must be re-verified by Super Admin before it can be used for a new payout request, even though it was verified before the change.

### 14. Daily Dummy Entries + Leader Assignment (NEW 13-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-013)

**Given** the dummy-entry setting is disabled (`dummy_entry_enabled = false`).
**When** the daily generation job runs.
**Then** zero `members` rows are created.
**Given** instead it is enabled with `dummy_entry_daily_count = 3`.
**When** the job runs.
**Then** exactly 3 new `members` rows are created, each `is_company_dummy=true`, `dummy_status=unassigned`, `sponsor_id` = the seeded company root Member's id, placed one after another down the root's Right leg (occupied-side traversal — the 2nd and 3rd entries land deeper down the same Right chain, never spilling to Left), each with a real sequential `GWL0N` Customer ID and a non-null `placeholder_name`.

**Given** a real member M registers using a valid sponsor's invite code, and M's Binary Position placement happens to fall under one of the 3 unassigned dummy entries above (a dummy occupies a real Binary Position slot, so a real registrant can land underneath one).
**When** M's registration payment is confirmed.
**Then** Level Income still credits M's real Sponsor/Direct chain normally (dummies are never anyone's Sponsor, so this is unaffected). **But** Pair/Reward's team-size fan-out and Income Booster's qualification walk both correctly **skip** the unassigned dummy ancestor — no `pair_entries` row and no `BoosterQualification` row is ever created _for_ the dummy, even though it structurally still counts toward a _different, real_ ancestor further up the chain's own team-size total. **Regression to test:** this must hold for the root Member too (also `is_company_dummy=true`, `dummy_status` permanently null) if a real member's chain ever reaches that far up.

**Given** one of the 3 unassigned dummy entries above.
**When** Super Admin assigns a real leader's details (name, email, mobile) to it.
**Then** the same `members` row (same id, same Customer ID, same tree position) gains a new `users` row (password seeded to the Customer ID, matching the normal registration precedent), `status` becomes `active`, `dummy_status` becomes `assigned`, and `dummy_assigned_at`/`dummy_assigned_by` are recorded. **Regression to test:** this leader is now a valid beneficiary for Pair/Reward and Booster going forward — a _later_ real registration under their subtree correctly credits them, unlike before assignment.
**Given** daily generation runs again after the assignment above, still enabled.
**Then** the new dummy entries continue down the Right side of the root exactly as before — since the assigned leader is now the bottommost node in that chain, the next occupied-side-traversal call naturally places new entries beneath them, with no special-cased "most recently assigned leader" tracking required.

### 15. Store Inventory — item-wise stock decrement on sale, blocked on insufficient stock (NEW 13-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-014)

**Given** Store S has one `store_inventory_items` row: "22K Gold Ring", metal=gold, weight=5.000g/unit, quantity=10, price=₹35,000/unit.
**When** a confirmed `new_sale` for this item, quantity=3, is recorded (`ConfirmStoreSale`).
**Then** the item's `quantity` becomes 7, and the `store_sales` row records `store_inventory_item_id`=this item, `quantity`=3 — the deduction and the sale confirmation commit in the same DB transaction.
**Given** the item's quantity is now 7.
**When** a sale for quantity=10 of the same item is attempted.
**Then** the sale is **blocked at confirmation** — no `store_sales` row is created, the item's `quantity` stays at 7 (`DOMAIN_LOGIC.md` §16.8, the same insufficient-balance-blocks-the-transaction pattern already used for Store Wallet deductions, §16.1). **Regression to test:** two truly concurrent sale attempts against a stock of 5, each requesting 3, must not both succeed — only one may confirm. Covered by a real, separate-process concurrency test, not a sequential double-call — see "Concurrency Verification" below (T-020 corrected this note, which previously referenced a Store Wallet concurrent-deduction test that did not actually exist yet).

### 16. Item Buyback — current-market-rate percentage, no compensation triggered (NEW 13-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-014)

**Given** `item_buyback_percent`=60 and today's `metal_rates` gold rate=₹6,000/gram, and member M brings a 10-gram gold item back to Store S that M originally bought at some earlier, different rate.
**When** Store S records the Buyback (`RecordItemBuyback`).
**Then** the buyback price is calculated on **today's** rate, not the original sale price: 10g × ₹6,000 = ₹60,000 metal value × 60% = **₹36,000** paid to M (outside the app, §17.4 — only the transaction is recorded). A `store_buybacks` row is created snapshotting `rate_per_gram_at_buyback`=6000, `buyback_percent`=60, `price_paid`=36000, `rule_version_id`; a `store_inventory_items` row is created/incremented for Store S with weight=10.000g, quantity+=1, recording the item back into stock (`DOMAIN_LOGIC.md` §16.7).
**Regression to test:** this Buyback creates **zero** `store_profit_distributions` rows and **zero** `income_ledger_calculations` rows — a Buyback is the reverse of a sale and never triggers Store Profit Distribution or Purchase/Repurchase Upline Income (`DOMAIN_LOGIC.md` §16.9).

### 17. Plan Jewellery Delivery via a Store — Store Profit Distribution fires independently of registration-time compensation (NEW 13-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-014)

**Given** member M registered on Plan C (5gm Gold) with `product_benefits` already recorded at registration (entry_date, rate_per_gram_at_entry), and today's gold rate is ₹6,000/gram, and Store Profit Distribution rates are Owner 2%, L1 0.5%, L2 0.25%, L3 0.25%.
**When** Store S's Admin marks this `product_benefits` row delivered through Store S (`RecordPlanJewelleryDelivery`), with the sale amount taken as 5g × ₹6,000 = ₹30,000.
**Then** a `store_sales` row (`transaction_type`=`new_sale`, `member_id`=M) is created for Store S, and exactly 4 `store_profit_distributions` rows fire on it: Store Owner ₹600, L1 ₹150, L2 ₹75, L3 ₹75 (`DOMAIN_LOGIC.md` §16.4/§16.10). **Regression to test:** this is independent of, and does not duplicate, the Level Income already paid when M's registration payment was originally confirmed (`DOMAIN_LOGIC.md` §6) — the two ledgers (`income_ledger_calculations` type=`level_income` from registration, `store_profit_distributions` from this delivery) are created at different times off different trigger events and must both exist without either being skipped.
**Given** instead M's plan jewellery is never marked delivered through any store (e.g. a Future Rate Booking not yet due for delivery).
**Then** no `store_sales`/`store_profit_distributions` rows are ever created for that `product_benefits` row — matching §16.4 scenario 3's conditional "if... at a given store" wording.

### 18. Report Export — queued lifecycle, row-count/file correctness, and role scope (NEW 14-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-018)

**Given** a Super Admin requests a CSV export of the Payment In report filtered to `date_from`/`date_to` covering exactly 3 of the company's real `payments` rows (out of a larger total).
**When** `RequestReportExport` is called, then `ProcessReportExport` is run (synchronously in tests via `Queue::fake()`'s `assertPushed` + directly invoking the job, matching this project's existing job-testing convention from `ScheduledJobsTest.php`).
**Then** the `report_exports` row transitions `pending` → `processing` → `ready`, `row_count`=3 (matching the filtered count, not the company-wide total), and the generated CSV file — read back and parsed — contains exactly 3 data rows plus a header row, each matching the 3 real `payments` rows' actual `mode`/`reference`/`amount`/`status`/date values, correctly escaped (a report with a comma inside a text field, e.g. a store name "A, B & Co.", must round-trip through CSV parsing as one field, not split into two).
**Regression to test:** a report request for a report type/filter combination matching **zero** rows still completes as `ready` with `row_count`=0 and a header-only file — never left `pending`/`failed` just because there's nothing to export.
**Given** an exception occurs mid-generation (e.g. a malformed filter reaching the query layer).
**Then** the `report_exports` row is marked `failed` with `error_message` populated, never left silently `processing` forever, and no partial/corrupt file is left downloadable.
**Given** a `role=admin` (Store Owner) or `role=member` user, authenticated.
**When** they request any `super-admin/reports/*` route, including attempting to `download` an existing, `ready` `report_exports` row by guessing/incrementing its numeric ID.
**Then** every request is rejected (403) — Reports Center access is Super-Admin-only per `DOMAIN_LOGIC.md` §2's "no company-wide... access" rule for Admin, and this is a separate module from Member's own M17 / Admin's own A06 reports, which stay untouched and independently scoped.

### 19. Super Admin network overview — true downline, Left/Right legs, status split, Store Owners (NEW 19-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-129)

**Given** this Binary Position tree under `R` (sponsor of `L1`, `R1`, `R2` is `R`; every member `active` unless stated): `R` → left `L1`, right `R1`; `L1` → left `L2` (status `draft`), right `R2` (owns a Store); `L2` → left `L3`; `R1` → right `R3` (company dummy, `dummy_status=unassigned`).
**When** `MemberNetworkSummary::forMember(R)` is computed.
**Then** `direct_count`=3 (Sponsor-based: `L1`, `R1`, `R2` — never the placement children); **left leg** total=4 (`L1`,`L2`,`R2`,`L3`) = active 3 + inactive 1 + dummy 0; **right leg** total=2 (`R1`,`R3`) = active 1 + inactive 0 + dummy 1; **team total**=6 (not 2 — the old `team_size` bug counted only immediate placement children); store owners in downline = 1 (`R2`, with their store name), all on the left leg. `total` for each leg equals `BinaryTeamSizeCounter::countSides()` for the same member (the two must never disagree).
**Given** the same tree, **When** computed for `L1`, **Then** left=2 (`L2`,`L3`), right=1 (`R2`); for a leaf (`L3`) left=0/right=0/store owners=[]; the counts never include the member itself.
**Given** the Member Management list's page contains `R`, `L1` and `L3`, **When** `MemberNetworkSummary::forMany([R, L1, L3])` runs, **Then** it returns the same numbers as three separate `forMember` calls, using one recursive query for the whole page (not one per row).
**Regression to test:** the list's "Store Owners only" filter matches exactly the members whose own user owns a Store (`R2` only), not members merely having one in their downline; a non-Super-Admin (`member`/`admin`) requesting `super-admin/members*` is still rejected.

### 20. Store Owner who is also a Member — two separate logins, two separate portals (NEW 19-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-131)

**Given** a user with `role=admin` who owns a store (Store ID `GWLST…`, store password) **and** has an `active` `members` row (Customer ID, initial password = Customer ID), e.g. the dev DB's `GWL37`.
**When** they log in on `/member/login` with Customer ID + password (or via OTP), **Then** the session records `goldwave_portal=member`; `/dashboard` renders `member/dashboard`; `/member/profile`, `/member/directs`, `/member/tree` are 200; every `/admin/*` route is 403 (they are "in" the Member Portal).
**When** the same user instead logs in with Store ID + store password on `/login`, **Then** the session records `goldwave_portal=store`; `/dashboard` renders `admin/dashboard` (the Store Dashboard) — **not** the member dashboard even though a `members` row exists; `/admin/sales` is 200; `/member/profile` is 403.
**Given** a plain `role=member` user, **Then** nothing changes: member routes 200, `/admin/*` 403 (role gate), regardless of portal value. **Given** a `role=admin` user with a store but **no** `members` row, **Then** member login with any Customer ID fails as before and `/member/*` stays 403. **Given** a `role=admin` user with a member row but no `goldwave_portal` in session (e.g. an old session), **Then** member routes are 403 and `/dashboard` shows the Store Dashboard — the member portal is only ever entered through the Member login.
**Regression to test:** Super Admin can still open `member/directs`/`member/tree` for any member (unchanged); `role=admin` + `portal=member` cannot use `super-admin/*`; logging out and logging in via the other door flips the portal (the value is set at every login, never carried over).

### 21. Book at Current Rate after registration — paid EMIs credited, maintenance on the remaining value (NEW 20-09-2026 — client reply + user confirmation, DOMAIN_LOGIC.md §3.0 / §21 T-116)

**Given** a member on Plan A (₹1,000/month × 20, 100gm Silver), registered on Future Rate, has paid **4 EMIs (₹4,000)**, and the silver rate is ₹350/gm.
**When** they open the Membership Plan page.
**Then** a "Book at Current Rate" quote shows: weight 100gm Silver; rate ₹350/gm; total value ₹35,000; paid 4 EMIs / ₹4,000; remaining value ₹31,000; pending EMIs 16; maintenance ₹310 (1% of ₹31,000); **new EMI ₹2,247.50** (31,000 ÷ 16 = 1,937.50, + 310); still to pay ₹35,960 (16 × 2,247.50).
**When** they confirm.
**Then** the 16 unpaid `emi_installments` rows are ₹2,247.50 each, the 4 paid rows keep ₹1,000, due dates are unchanged; `emi_schedules` is `current_rate` with `rate_per_gram_at_booking = 350`, `fixed_weight_grams = 100`, `maintenance_cost = 310`, `installment_amount = 2247.50`, `installments_paid_at_booking = 4`, `amount_paid_at_booking = 4000`, `current_rate_booked_at` set; the Membership page now shows the 100gm weight; the button is gone.
**Given** a second fixture — Plan D (₹10,000/month × 10, 10gm Gold), 2 EMIs paid (₹20,000), gold ₹6,000/gm.
**Then** total ₹60,000; remaining ₹40,000; 8 pending; maintenance ₹400; **new EMI ₹5,400** (40,000 ÷ 8 = 5,000, + 400). (Do not special-case Plan A.)

**SUPERSEDED 28-09-2026 (T-167, user decision): maintenance now declines every month.** The figures above were the flat-maintenance rule. From T-167, the principal is the same every month (remaining value ÷ pending EMIs), and each month's maintenance is 1% of the value **still remaining at that installment**, so every EMI is a little smaller than the one before. Maintenance is rounded to 2 decimals per month. Any principal rounding remainder goes into the last EMI, so the principals always add up to exactly the remaining value.

- **Plan D fixture (clean numbers):** principal ₹5,000 × 8; maintenance ₹400, 350, 300, 250, 200, 150, 100, 50 → **EMIs ₹5,400, 5,350, 5,300, 5,250, 5,200, 5,150, 5,100, 5,050**. Still to pay **₹41,800** (40,000 + 1,800). The schedule stores `installment_amount = 5400` (the first EMI) and `maintenance_cost = 400` (the first month's).
- **Plan A fixture:** principal ₹1,937.50 × 16; EMI 1 = 1,937.50 + 310.00 = **₹2,247.50**; EMI 2 = 1,937.50 + 290.63 (1% of 29,062.50) = **₹2,228.13**; EMI 3 = 1,937.50 + 271.25 = ₹2,208.75; … EMI 16 = 1,937.50 + 19.38 (1% of 1,937.50) = **₹1,956.88**. Total maintenance ₹2,635.04 (2,635 exact, plus 8 half-paisa round-ups). Still to pay **₹33,635.04**.
- The unpaid installments are updated **in installment-number order** with these amounts. Paid rows and due dates are untouched.
- **With making charges (T-165, 28-09-2026):** the booking's total value is metal value plus the making % recorded with the rate; hallmark and GST are not part of it. Plan D, gold ₹6,000/gm (₹60,000 per 10 gm), making **12%**, 2 EMIs paid (₹20,000) → metal ₹60,000 + making ₹7,200 = total **₹67,200**; remaining ₹47,200 over 8 → principal ₹5,900; **EMI 1 = 5,900 + 472 = ₹6,372**; EMI 2 = 5,900 + 413 = ₹6,313; … EMI 8 = 5,900 + 59 = ₹5,959. Still to pay **₹49,324** (47,200 + 2,124). With making 0% every earlier fixture is unchanged.
**Regression / guard cases to test:** (a) a schedule already on Current Rate cannot be booked again and its amounts are untouched; (b) with the paid amount ≥ total value (e.g. silver at ₹30/gm → ₹3,000 < ₹4,000 paid) the request is rejected and nothing changes; (c) with an installment payment still `pending` (cash awaiting approval) the request is rejected; (d) if the metal rate changed, or another EMI was paid, between quote and confirm, the request is rejected as stale; (e) all EMIs paid → no button and a direct request is rejected; (f) a one-time plan (E/F) or a member with no EMI schedule never sees the button and cannot post; (g) a Future Rate member's Membership page exposes no weight; (h) a member cannot book another member's schedule (the action always resolves the caller's own schedule).

### 22. Super Admin reverts a Current Rate booking — only while no EMI was paid after it (NEW 21-09-2026 — user decision, DOMAIN_LOGIC.md §3.0)

**Given** scenario 21's member (Plan A, 4 EMIs paid, booked at the Current Rate: 16 unpaid installments at ₹2,247.50, schedule `current_rate`).
**When** a Super Admin reverts with the reason "Booked by mistake".
**Then** the 16 unpaid installments are ₹1,000 again, the 4 paid ones are untouched, due dates unchanged, the schedule is `future_rate` with `installment_amount = 1000`, and `metal_rate_id`, `rate_per_gram_at_booking`, `fixed_weight_grams`, `maintenance_cost`, `current_rate_booked_at`, `installments_paid_at_booking`, `amount_paid_at_booking` are all null. Two `emi_rate_booking_events` rows exist for the schedule: `booked` (by the member) and `reverted` (by the Super Admin, with the reason).
**Then** the member's Membership page shows Future Rate, no weight, and the "Book at Current Rate" button again — a fresh booking works and is logged as a second `booked` event.
**Guard cases:** (a) an EMI paid after the booking (5 paid vs 4 at booking) → revert refused, nothing changes; (b) an installment payment still `pending` → refused; (c) a schedule that was Current Rate from registration (no `current_rate_booked_at`) → refused; (d) a Future Rate schedule → refused; (e) an empty reason → validation error; (f) a member or Admin (non-Super-Admin) posting the revert route → 403, and a member cannot revert their own booking.

### 23. Razorpay online payment — order, verification, webhook, idempotency (NEW 22-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §10.1 / §21 T-137; network is always faked, real Razorpay is never called in tests)

**Given** Razorpay keys are configured and a Plan A member has a pending online registration payment of ₹1,000.00.
**When** the gateway creates the intent.
**Then** exactly one `POST /v1/orders` is sent with HTTP Basic auth (key id : key secret), `amount = 100000` (paise), `currency = INR`, `receipt = "GW-<payment id>"`; the returned order id is saved in `payments.gateway_order_id`; the returned redirect URL is a **signed** `payments/{payment}/checkout` link. Asking again for the same pending payment sends **no** second order request (the order is reused). An unsigned checkout URL is refused (403).
**When** the member completes Checkout and the page posts back `razorpay_payment_id`, `razorpay_order_id`, `razorpay_signature` where the signature is a valid HMAC-SHA256 of `order_id|payment_id` with the key secret, and Razorpay's payment record for that id says `captured`, the same order id, `amount = 100000`, `INR`.
**Then** the payment becomes `paid` with `provider_reference = <razorpay payment id>`, the membership activates (Customer ID assigned) and `PaymentConfirmed` fires exactly once.
**Variants that must NOT activate anything (payment stays `pending`):** (a) a wrong signature; (b) a signature valid for a different order id; (c) Razorpay reports a different amount or currency; (d) Razorpay reports the payment `failed` / `created`; (e) the Razorpay lookup itself fails (network error) — the member sees a "will be confirmed automatically" message. **Authorized payment:** when Razorpay reports `authorized`, a `POST /v1/payments/{id}/capture` with the same amount and currency is sent first and the payment is confirmed only if it then reports `captured`.
**Webhook:** a body signed with the webhook secret (`X-Razorpay-Signature`, HMAC-SHA256 of the **raw** body) with event `order.paid` (or `payment.captured`) for our order and the right amount → the same confirmation as above. A tampered body or missing/wrong signature → 400, nothing changes. Replaying the identical webhook, or verifying after the webhook already confirmed → no second activation/income (`PaymentConfirmed` still once). `payment.failed` and any other event → 200 and ignored (payment stays `pending`, retryable). An order id we do not know → 200 and ignored. A signed webhook whose amount differs from our payment → not confirmed.
**Gateway selection:** no Razorpay keys → `FakePaymentGateway` (non-production only); both keys set → `RazorpayGateway`; production with no keys → refuses to boot the gateway (never falls back to the fake one). **EMI:** an online EMI installment payment goes through the same gateway and confirms the installment identically.

### 24. Notifications — bell, inbox, read state, channel failures (NEW 22-09-2026 — pre-coding pass, DOMAIN_LOGIC.md §21 T-139…T-142)

**Given** a member submits a cash EMI payment of ₹1,000 (installment 3) and a Super Admin exists.
**Then** the Super Admin has exactly one unread notification "Cash payment awaiting approval" (category `payment`, body names the member, ₹1,000.00 and "EMI #3", link to Cash Payments); no other user has one. A cash **registration** creates the same alert (body says "new registration").
**When** the Super Admin approves it → the member gets "Cash payment approved" (database + email + SMS); when rejected → "Cash payment rejected". A member with no email/mobile simply skips those channels.
**Given** a member files a profile change request → Super Admin gets "Profile change request" (category `request`, link to the requests queue); approve/reject → the member gets the reviewed notification. A payout request → Super Admin "Payout request" with the amount. Pending-profile submission with bank details → Super Admin "Bank details to verify" linking to that member.
**Bell:** the shared Inertia `notifications` prop has `unread_count` and the 6 latest items for the logged-in user only; another user's notifications never appear. **Open:** `GET notifications/{id}/open` marks that notification read and redirects to its link; someone else's notification id → 404; a link that is not an internal path is never followed.
**Page:** category tabs list only categories that have items, with unread counts; "Unread only" hides read ones; "Mark all as read" clears every unread one for that user only; pagination is 15 per page; a Super Admin sees `super-admin/notifications`, a member `member/notifications`, a Store Owner `admin/notifications`.
**Failure isolation:** if the mail or SMS channel throws, the business action still succeeds, the bell notification exists and the error is logged. **Legacy:** an old `ProfileChangeRequestReviewed` row (no title/category, attached to the Member) is moved to the member's user and still renders sensibly.

### 25. SMS gateway — one path for OTP and notifications (NEW 22-09-2026)

**Given** `SMS_DRIVER=log` (default). **When** an OTP is requested by mobile **or** a notification with the SMS channel is sent. **Then** both go through `SmsGatewayContract`: the log driver records recipient + text, nothing is sent to any network. `NOTIFY_SMS_ENABLED=false` removes the SMS channel from every notification; a user without a mobile number is skipped; a throwing gateway is caught and logged.

### 26. EMI due reminders — schedule, idempotency, eligibility (NEW 22-09-2026 — DOMAIN_LOGIC.md §21)

**Given** Plan A member (active), installments due on 17-10-2026 (#2, `upcoming`), 17-11-2026 (#3). **When** the reminder job runs on 14-10-2026 → one "EMI due in 3 days" reminder for #2 (bell + email + SMS); running it again the same day sends nothing. On 17-10-2026 (status `due`) → one "EMI due today". On 18-10-2026 (`overdue`) → one "EMI overdue"; on 25-10-2026 → one more (7 days later); nothing on 19-10…24-10. Installment #3 gets **no** reminder while #2 is unpaid (only the earliest unpaid installment is reminded). Paying #2 stops its reminders. A member whose status is not active, a fully paid schedule and a member without a user get none. Reminder text carries the amount and DD-MM-YYYY due date and links to the EMI Schedule page.

### 27. Earnings Verification — independent re-computation catches what the Actions got wrong (NEW 22-09-2026)

**Given** a chain GWL900 → A → B → C registered and approved through the real Actions (each a ₹20,000 Plan E cash payment), and a store sale of ₹10,000 by C at a store whose owner is a member sponsored by C.
**Then** `earnings:verify` (and the Super Admin page) report **0 errors** across Level Income (3 payments), Purchase/Repurchase (1 sale), Store Profit (1 sale), Pair entries, Booster, Wallet ledger links and Wallet balances.
**Tampering that must be caught, each with a readable message naming the payment/sale/member:** a Level Income row's amount, rate or beneficiary changed; a level row deleted, or a paid payment with no Level Income rows at all; a Purchase/Repurchase or Store Profit amount changed; a wallet entry's amount changed, deleted, or an orphan entry added; a member's cached wallet balance changed; a Pair entry moved to the other leg or deleted; a Pair reward whose value, consumed-entry counts or milestone do not match, or a consumed entry with no reward; a Booster month with the wrong amount/date, or "paid" with no wallet entry.
**Not an error:** an upline whose status changed after the payment (skipped as inactive then, active now — or the reverse) is a **warning**. The command exits 0 clean, 1 on any error, 2 for an unknown check name; the Super Admin page shows a report only after "Run verification" and is Super-Admin-only. **Not re-derived (documented limits):** whether a member qualified for a Booster level, and Monthly Draw eligibility/winners.

### 28. Dummy entries on EMI — silent installment #1, no compensation until assignment, then a fresh schedule (NEW 22-09-2026 — user decision, DOMAIN_LOGIC.md §14.2/§14.3 T-149)

**Given** `dummy_entry_enabled = true`, `dummy_entry_daily_count = 1`, `dummy_entry_plan_code = 'A'` (₹1,000 × 20 installments, 100gm Silver).
**When** the daily generation job runs (or Super Admin clicks "Generate Now").
**Then** the new dummy entry gets a full `emi_schedules` row (`installment_amount = ₹1,000`, `total_installments = 20`, `rate_booking_method = future_rate`) plus exactly **one** `emi_installments` row (`installment_no = 1`, `status = paid`) linked to a `payments` row (`type = registration`, `mode = cash`, `status = paid`, `cash_status = approved`) created directly as paid — never through `InitiateEmiInstallmentPayment`/`ApproveCashPayment`. **Then**, because of that: the payment never appears in the Super Admin Cash Payments queue, `PaymentConfirmed` is never dispatched for it, and zero `IncomeLedgerCalculation`/`PairEntry` rows reference it — no compensation of any kind is triggered, to any upline, ever, for this payment.
**Given** the entry stays unassigned for several months (generated 01-09-2026, still unassigned on 15-12-2026).
**Then** it still has exactly 1 `emi_installments` row — no installment #2 is generated while unassigned, so there is nothing to be "next EMI due" for a dummy.

**Given** the same entry, still unassigned on 15-12-2026.
**When** Super Admin assigns a real leader's details to it (`AssignDummyEntryToLeader`).
**Then** installments #2–20 (19 rows) are generated in the same transaction, anchored to **today (15-12-2026)**, not the 01-09-2026 generation date: installment #2's `due_date = 15-12-2026` with `status = due` (no grace period — a due date reached today is immediately due, matching `GenerateEmiInstallments`' own rule), installment #3's `due_date = 15-01-2027` with `status = upcoming`, and so on monthly. **No catch-up and no back-dating** for the 3½ months the entry sat unassigned.
**Given** the now-real leader pays installment #2 themselves (cash or online) through the ordinary EMI Schedule page.
**Then** this is an entirely ordinary EMI payment from here on — `PaymentConfirmed` fires, and Level Income/Pair/Booster evaluate normally against the leader's real Sponsor/Placement chain, exactly like any other member's EMI installment.

**Given** the dummy-seeded leader's Sponsor chain terminates at the seeded company root (`is_company_root = true`), as it always does for a dummy-originated leader.
**When** any of their real payments (or a real downline member's payment that reaches the root through the chain) fires Level Income, Purchase/Repurchase Income, or Store Profit Distribution.
**Then** the company root is **never** credited — each Action records `eligibility_status = skipped`, `skip_reason = upline_dummy` for that level (Store Profit Distribution has no audit row for its skip; it silently omits the level). **Regression to test:** this must also hold for a still-_unassigned_ dummy that happens to sit in a real member's Sponsor chain (structurally rare, since dummies are never sponsors of real members, but the guard is unconditional on `is_company_dummy && dummy_status !== 'assigned'`, not root-specific). `EarningsVerifier` independently re-derives and confirms this — including a tamper case where a wrongly-credited root/dummy row is caught with a message naming the beneficiary.

**Not fixed, flagged instead (`DOMAIN_LOGIC.md` §21):** a dummy-turned-leader can never become Booster-qualified through the normal pipeline, since their conceptual "registration" (installment #1) never dispatches `PaymentConfirmed`, and Booster's own qualification listener only reacts to `payments.type = registration` — every real payment they make afterward is `type = emi_installment`, which that listener's filter excludes.

### 29. Purchase / Repurchase / Buyback — member vs. walk-in (NEW 23-09-2026 — user decision, DOMAIN_LOGIC.md §16.11 T-150)

**Given** the Store Admin selects transaction type Repurchase on the Sales form, with no Customer ID entered.
**When** the form is submitted.
**Then** the request is rejected with a `customer_id` validation error — a Repurchase always requires an existing member, enforced both by `RecordStoreSaleRequest` (`required_if:transaction_type,repurchase`) and, as the real source of truth, by `ConfirmStoreSale` itself (so any other caller is protected too).

**Given** the Store Admin selects transaction type Purchase, with no Customer ID entered.
**When** the form is submitted with valid item/amount details.
**Then** the sale is recorded with `member_id = null` — this is a normal, first-class walk-in Purchase, not an error. Purchase/Repurchase Upline Income (§15) does not fire (no purchasing member to credit), but Store Profit Distribution (§16.4) still fires in full, based on the **store owner's own** Sponsor/Direct chain — a walk-in customer has no bearing on it.
**Given** the same, but with a valid Customer ID entered instead.
**Then** the sale is recorded with `member_id` set, and both Purchase/Repurchase Upline Income (§15, to the purchasing member's own chain) and Store Profit Distribution (§16.4) fire.

**Given** a Buyback with no Customer ID and no walk-in name.
**When** the form is submitted.
**Then** the request is rejected with a `walk_in_name` validation error — exactly one identity path (Customer ID or walk-in name) is required, never neither.
**Given** a Buyback with a walk-in name ("Ramesh Kumar") and mobile, no Customer ID.
**When** the form is submitted.
**Then** the `store_buybacks` row is recorded with `member_id = null`, `walk_in_name = 'Ramesh Kumar'`, `walk_in_mobile` set — same pricing formula as a member buyback (§16.7), and still never touches `store_profit_distributions`/`income_ledger_calculations` (§16.9) either way.
**Given** a Buyback with a valid Customer ID and no walk-in name.
**Then** the row is recorded with `member_id` set and both `walk_in_name`/`walk_in_mobile` null — identical to the pre-23-09-2026 member-only behavior.

**Given** `new_sale` is submitted directly to the manual Sales form endpoint (`POST /admin/sales`).
**Then** the request is rejected — `RecordStoreSaleRequest` only accepts `purchase`/`repurchase` since 23-09-2026; `new_sale` is reserved for `RecordPlanJewelleryDelivery`'s automatic path (§16.10), which calls `ConfirmStoreSale` directly and never goes through this Request.

### 30. Store-Wallet-Funded Cash Collection, Jewellery Restock Shipments, and Assisted Registration (NEW 24-09-2026 — user decision, DOMAIN_LOGIC.md §12.2/§16.12, T-151/T-152/T-153)

**Given** a member initiates a cash EMI installment payment (or a cash registration), creating a `pending` `payments` row.
**When** a Store Admin finds them by Customer ID on the Sales page and clicks "Collect via Store Wallet".
**Then** the store's own Store Wallet is debited the exact payment amount, the payment becomes `status=paid` with `mode` still `cash` and `paying_store_id` set to that store, and — for an EMI installment — the installment becomes `paid`, or — for a registration — the member is activated (Customer ID assigned, `status=active`), exactly as `ApproveCashPayment` would, with no separate Super Admin approval step.
**Given** the store's own Store Wallet balance is less than the payment amount.
**Then** the collection is blocked with an `amount` validation error, and the payment stays `pending`.

**Given** a member's plan-jewellery delivery (`RecordPlanJewelleryDelivery`) at Store X, where the member's `paid` registration payment's `paying_store_id` is **not** Store X (paid online, paid cash with no store, or paid cash but settled through a different store).
**Then** a `store_restock_shipments` row is created in the same transaction as the delivery, `status=owed`, snapshotting the plan's item name/metal/weight and the delivery's sale amount as `value`.
**Given** instead the registration payment's `paying_store_id` **is** Store X (settled via T-151's Store-Wallet-Funded Cash Collection at that same store).
**Then** no restock shipment is created — the store already holds the money.
**Given** an owed shipment.
**When** Super Admin marks it "Mark Sent".
**Then** `status=sent`, `sent_at`/`sent_by` recorded; the store cannot yet confirm it received (still-`owed` and already-`received` shipments both reject a "Confirm Received" attempt), and a different store cannot touch this shipment at all (403).
**When** the store (or Super Admin) then confirms it received.
**Then** `status=received`, and the item is added to that store's `store_inventory_items` via `AllocateStoreInventoryItem`'s existing merge-or-create logic (quantity 1, price = the shipment's snapshotted value).

**Given** a logged-in Member (or Store) opens "Register a New Member" (`/member/register-new` or `/admin/register-new`) and registers a **different, new** member — same fields as the public `/join` form, including a manually-typed sponsor code.
**When** they choose payment mode **Wallet** and submit.
**Then** `RegisterMember` runs exactly as it does for the public flow (creating the new member + a `pending` registration payment, `mode=wallet`), and `ConfirmWalletFundedRegistration` immediately settles it in the same request: the logged-in payer's own wallet (Member's `wallet_balance` via `WalletLedgerService::debit()`, or the Store's own Store Wallet) is debited the registration amount, the Company Wallet is credited the same amount (`company_wallet_ledger_entries`, category `assisted_registration`), the payment becomes `paid` with `paying_member_id` or `paying_store_id` set (never both), and the **new** member is activated — with their own Level Income/Pair/Booster/etc. all evaluating from their own Sponsor/Placement chain exactly as normal, no special treatment for how the payment was funded.
**Given** the payer's wallet balance is less than the registration amount.
**Then** the request is blocked with an `amount` validation error; the new member and their `pending` payment row still exist (mirroring a normal registration's pending state) — no wallet was touched.
**Given** payment mode Cash or Online is chosen instead (still available on this form).
**Then** behavior is completely unchanged from the public `/join` flow — a pending cash payment (Super Admin approval) or a Razorpay checkout redirect.

### 31. Store sale priced automatically at the current rate — locked amount, income on metal value only (NEW 28-09-2026 — user decision, DOMAIN_LOGIC.md §21 "28-09-2026 feedback batch", T-169)

**Given** the current gold rate row is ₹60,000 per 10 gm (₹6,000/gm) with making **12%**, and Super Admin's `store_gst_percent` is **3**.
**When** a store records a Purchase of one 5 gm gold item (from inventory, or entered with metal and weight).
**Then** the store types **no** rate, amount or GST. The sale is priced by the server: metal ₹30,000 (5 × 6,000) + making ₹3,600 = subtotal (`sale_amount`) **₹33,600**; GST 3% = **₹1,008**; total **₹34,608**. The row snapshots `metal_rate_id`, `rate` (per gram), `metal_value` 30,000, `making_charge_percent` 12, `making_charges` 3,600 and `gst_percent` 3. (The user's own worked example adds ₹45 hallmark before GST → subtotal 33,645, GST 1,009.35, total 34,654.35. Hallmark comes with T-171.)
**Then** Store Profit Distribution and Purchase/Repurchase income are calculated on the **metal value ₹30,000 only**, e.g. the Store Owner's 2% = ₹600, not 2% of 33,600. Historic rows without `metal_value` keep using `sale_amount`.
**Given** quantity 2 of the same item → every figure doubles (metal 60,000, making 7,200, GST 2,016, total 69,216).
**Given** no rate has ever been set for the metal → the sale is refused with a `metal` error. A rate entered on an earlier day keeps applying until a newer one is entered.
**Given** a manual (non-inventory) item → metal **and** weight are required.

### 32. Current Rate booking needs Super Admin approval (NEW 28-09-2026 — user decision, DOMAIN_LOGIC.md §3.0 T-166 note)

**Given** scenario 21's member (Plan A, 4 EMIs paid) presses "Request Booking at Current Rate".
**Then** a `current_rate_booking_requests` row is `pending`. The schedule and every installment are **unchanged** (still ₹1,000). The Membership page shows "Current Rate booking requested" instead of the button, and a second request is refused. Every Super Admin gets the notification immediately (bell + page; email and SMS channels too). The Super Admin dashboard shows 1 pending request and an alert. The Rate Booking Requests page shows the metal to buy: 100 g silver, rate per 10 gm, metal value, making, total ₹35,000, 16 pending EMIs, new EMI first → last.
**When** Super Admin approves (posting the rate id and paid count they were shown).
**Then** exactly scenario 21's booking is applied. The `booked` event is performed by the Super Admin, the request is `approved`, and the member is notified.
**Approval-day rule:** Plan D with 2 paid requests; before approval the member pays EMI 3 and gold moves to ₹6,500/g → the approval quote is 3 paid / 7 pending at ₹6,500. Approving gives 65,000 − 30,000 = 35,000 over 7, so **EMI 4 = 5,000 + 350 = ₹5,350**. An overdue unpaid EMI still counts as pending.
**Stale view:** if an EMI was paid after Super Admin loaded the page (they posted 4 paid, now 5) → refused, and the request stays pending.
**Cancel:** an empty message is refused. With a message, the request is `cancelled`, the schedule is untouched, and the EMI Schedule page shows "cancelled on DD-MM-YYYY" with Super Admin's message. The member may request again. A member cannot open the Super Admin queue (403).

### 33. Bills — generated on request, duplicates, hallmark/HUID, company delivery (NEW 28-09-2026 — user decisions, DOMAIN_LOGIC.md §16.2 T-171 note)

**Store bill (the user's own worked example):** 5 g gold at ₹60,000 per 10 gm, 12% making, 3% GST. The sale is recorded at subtotal 33,600 / GST 1,008 / total 34,608 with **no bill**. When "Generate bill" is used with **Hallmarked** ticked and one piece (HUID `AB12CD`, charge ₹45), the result is subtotal **₹33,645**, GST **₹1,009.35**, total **₹34,654.35**. The HUID is stored (upper-cased) and `hallmark_charges` = 45. The Store Owner's income is unchanged at 2% of the ₹30,000 metal value = ₹600.
**Guards:** the HUID count must equal the quantity; a HUID is 6–8 letters/digits (T-175, 29-09-2026; 5 or 9 characters is refused) and may not repeat. A second "Generate bill" is refused. Opening the bill right after generating shows **ORIGINAL**, and every later view shows **DUPLICATE COPY** with the same number. No bill → the invoice URL is 404. Super Admin can open any generated store bill.
**Company delivery:** a Current Rate member (100 g silver locked at ₹300/g). Today's silver row has 10% making and GST is 3%. Super Admin delivers "Silver anklet" 50 g × 2 with 2 HUIDs at ₹45 each → metal **₹30,000** (locked rate) + making **₹3,000** + hallmark **₹90** = **₹33,090**; GST **₹992.70**; total **₹34,082.70**; bill `GWD-…`. Before the last EMI is paid, delivery is refused ("Delivered after the last EMI — N EMI(s) still to pay"). The entitlement row is created on delivery and marked delivered. There is **no income** (no store sale, no Purchase/Repurchase row, wallet unchanged), and a second delivery is refused.
### 34. System Maintenance — an entry inserted directly under the root (NEW 29-09-2026 — user decision, DOMAIN_LOGIC.md §2 T-174 note)

**Given** member A sits on the root's Left (sponsor = root). **When** Super Admin inserts on the Left.
**Then** a new entry X is created exactly like a daily dummy entry: unassigned company dummy, the dummy plan (default Plan A), sponsor = root, installment #1 silently paid. X also has `benefits_limited = true`. X takes the root's Left slot and A moves under X on the **Left**; A's sponsor is still the root. A second Left insert Y takes the root's Left slot and X moves under Y (Left): repeated inserts form a line. An insert on an empty side just takes that slot.
**Given** X is assigned to a leader and member B joins with sponsor X on X's Right (Plan E).
**Then** X gets B's pair entry on its Right leg. B's Level 1 row is `skipped` / `benefits_limited`, and X's wallet stays empty. X is never paid Level Income, Purchase/Repurchase (not even its own self 2%), Store Profit or Draw (including the Draw upline benefit), and X never enters a Draw group. A joined before X existed, so X has no pair entry from A. X's Booster team counts the whole live subtree, including A. The Earnings Verifier reports **0 errors**: it ignores an ancestor that was created after the joining.
**Access:** an Admin gets 403 on the page and on the insert. A side other than `left`/`right` is refused.

### 35. Pair/Reward — each milestone needs 2 more qualified directs (NEW 29-09-2026 — user decision, DOMAIN_LOGIC.md §7.3, T-178)

**Given** the default milestones (M1 5L/5R, total 2 directs; M2 50L/50R, total 4 directs; ₹50 per silver entry) and beneficiary P with **55 unused Left and 55 unused Right** silver entries.
**When** P has 3 qualified directs (all Plan E, registration paid) and the month-end evaluation runs.
**Then** only **M1** is paid: 5L + 5R consumed, ₹500. M2's entries are there (50L/50R left), but 3 < 4 directs, so 50L/50R carry forward unconsumed.
**When** a 4th Plan E direct joins (registration paid) and the evaluation runs again.
**Then** **M2** is paid: 50L + 50R consumed, ₹5,000. Wallet total ₹5,500.
**Given** instead P starts with 4 qualified directs and the same 55L/55R. **Then** a single run pays **both** M1 and M2 (₹5,500), as before.
**Given** P has 2 Plan E directs plus one Plan A direct with 5 of the 6 required EMIs paid, and 55L/55R. **Then** only M1 is paid (the Plan A direct is not counted yet). Once its 6th EMI is paid, P has 3 qualified directs, which is still < 4, so M2 is still not paid. A direct that is not `active` (e.g. `cancelled`) never counts.
**Regression to test:** Booster's own Min. Directs (`EvaluateBoosterQualification`) is unchanged. `earnings:verify` warns when a paid milestone's member currently has fewer qualified directs than that milestone's total.

### 36. Level Income — each level needs 2 more qualified directs; short of them the income is held (NEW 29-09-2026, T-179; hold-and-release CHANGED 30-09-2026, T-186 — user decisions, DOMAIN_LOGIC.md §6)

**Given** the default `level_income_min_directs` (L1 = 2, L2 = 4, L3 = 6 …) and the default Silver rates (L1 5%, L2 2%, L3 1%). There is a sponsor chain S3 → S2 → S1 → P: S1 sponsors P, S2 sponsors S1, and S3 sponsors S2. Counting their Plan E directs with registration paid (the chain link itself included): **S1 has 2**, **S2 has 3** and **S3 has 6**.
**When** P's ₹20,000 Plan E registration payment is confirmed.
**Then** L1 → S1 is **paid ₹1,000** (5%; 2 ≥ 2). L2 → S2 is **`held` ₹400** (`insufficient_directs`, 3 < 4; 2% of ₹20,000, no wallet entry yet). L3 → S3 is **paid ₹200** (1%; 6 ≥ 6). Levels 4–12 are `chain_too_short`.
**When** S2 then gets a 4th qualified direct. **Then** (CHANGED 30-09-2026, T-186 — was "lapsed, never paid later") the held row becomes `paid` ₹400 with `released_at` set, S2's wallet gets one confirmed ₹400 credit, and a second release run pays nothing more.
**Given** S1's second direct is a Plan A member with 5 of 6 EMIs paid. **Then** S1 has 1 qualified direct, so L1 on P's payment is `held` `insufficient_directs`. A direct that is not `active` never counts either.
**T-186 release rules to test:**
- Each level is released on its own count. A beneficiary at 2 directs holding only an L2 row (needs 4) gets nothing.
- A beneficiary who is not `active` keeps the row held, and it is released once they are active again.
- Through the real flow, a second direct's cash approval releases the sponsor's held L1 at once: S1's wallet = ₹1,000 released + ₹1,000 L1 on the new payment.
- Publishing a rule version that lowers L2 to 1 direct releases every held L2 row. In the test that is ₹400 + ₹400 for S2.
**Regression to test:** Purchase/Repurchase and Store Profit rows ignore the directs rule. A rule version without `level_income_min_directs` pays exactly as before. `earnings:verify` accepts a `held` row (amount = rate × payment) while the beneficiary still has fewer directs than the active version needs. It **warns** "should have been released" when the count is met but the row is still held. A released row is checked like any paid row and has exactly one wallet credit.

### 37. Pay All Remaining EMIs at once (NEW 30-09-2026 — user decision, DOMAIN_LOGIC.md §5 point 9, T-184)

**Given (Future Rate)** a Plan A member (₹1,000 × 20, Silver) has paid EMIs 1–4. EMI 5 is `overdue` and 6–20 are `upcoming`, which makes 16 unpaid EMIs. Their sponsor chain is S1 → S2 → S3 (directs gate off), and the Silver rates are L1 5%, L2 2%, L3 1%.
**When** they choose "Pay All Remaining EMIs" by cash and Super Admin approves.
**Then** one `payments` row is created: `type = emi_installment`, amount **₹16,000**, `covers_installments = 16`. EMIs 5–20 all point to it and all become `paid`, with amounts unchanged at ₹1,000. Level Income is paid on ₹16,000: **S1 ₹800, S2 ₹320, S3 ₹160**, one set of 12 rows. The paid count goes from 4 to 20, which is ≥ 6, so the Pair entries are created now, once. Plan-jewellery delivery is no longer refused.
**Given (Current Rate)** a Plan D member (₹10,000 × 10, Gold) booked at the Current Rate with 2 EMIs paid, using the T-167 clean fixture of scenario 21: remaining ₹40,000 over 8, principal ₹5,000, EMIs ₹5,400, 5,350, 5,300, 5,250, 5,200, 5,150, 5,100, 5,050. They then paid EMI 3 (₹5,400) and EMI 4 (₹5,350) one by one.
**When** they pay all remaining EMIs.
**Then** the amount is **₹30,000** (40,000 − 5,000 × 2). This is the principal of the 6 unpaid EMIs with no maintenance; with maintenance it would have been ₹31,050. After confirmation EMIs 5–10 are `paid` at **₹5,000 each** (sum ₹30,000). Level Income uses the Gold rates on ₹30,000, for example L1 at 2% = **₹600**.
**Rounding check (Current Rate, Plan A fixture of scenario 21):** remaining ₹31,000 over 16, principal ₹1,937.50. After 1 EMI paid since booking, the full amount is 31,000 − 1,937.50 = **₹29,062.50**, which is 15 rows × ₹1,937.50.
**Guards to test:**
- no unpaid EMI means the option is refused and not offered;
- an unpaid EMI with a `pending` payment (cash awaiting approval) makes the full payment refused;
- while a full payment is pending, a single-EMI payment is refused;
- a pending Current Rate booking request is cancelled with the system message when a full payment is initiated;
- if a cash full payment is rejected, no installment changes (still unpaid, amounts unchanged), and paying again works;
- a one-time plan member (E/F) has no option;
- a member cannot pay another member's schedule;
- approving the same full payment twice changes nothing more.

### 38. An overdue EMI holds the member's earnings until the record is clear (NEW 30-09-2026 — user decision, DOMAIN_LOGIC.md §12, T-182)

**Given** member M is on Plan A and has paid EMIs 1–4. **EMI 5 is `overdue`**, and M's wallet balance is ₹0. P is sponsored by M (M is P's Level 1; directs gate off; Silver L1 5%).
**When** P's ₹20,000 Plan E registration is confirmed.
**Then** the Level 1 row to M is `paid` ₹1,000 as usual. Its wallet credit is **`pending` (held)**, and M's `wallet_balance` stays **₹0**. M's wallet page shows ₹1,000 held with "Pay your overdue EMI to release it".
**When** M pays EMI 5 (₹1,000, cash approved).
**Then** the held ₹1,000 becomes `confirmed` and M's balance is **₹1,000**. EMI 5's own Level Income goes to M's upline as usual.
**Given** instead that EMIs 5 **and** 6 are overdue. **Then** paying EMI 5 alone keeps the ₹1,000 held (still ₹0), and paying EMI 6 releases it. "Pay All Remaining EMIs" (scenario 37) also releases it.
**Pair/Reward:** M has 5L/5R unused entries and 2 qualified directs, and EMI 5 is overdue at month-end. **Then** no reward is paid and the 10 entries stay unused. After M pays, the next month-end pays **₹500**.
**Booster:** M holds a Level 1 schedule, and month 2 (₹5,000) falls due while EMI 5 is overdue. **Then** the daily processor leaves it `pending`. After M pays EMI 5, the next run pays it.
**Unaffected (regression):** a Plan E member (no EMI schedule) is credited at once; a member whose EMIs are merely `due` (not overdue) is credited at once. `earnings:verify` accepts a held credit while the member is overdue, warns when a held credit remains with no overdue EMI, and the wallet balance check counts only confirmed credits.

### 39. Store upline income unlocks at 10 qualified directs, for life (NEW 30-09-2026 — user decision, DOMAIN_LOGIC.md §15/§16.4, T-183)

**Given** `store_income_min_directs = 10` and the Silver defaults: Purchase/Repurchase self 5%, L1 2%, L2 1%; Store Profit owner 2%, Sponsor L1 0.5%, L2 0.25%. Buyer B's sponsor chain is U1 → U2. U1 has **9** qualified directs (B included) and U2 has **10**. Every direct is Plan E with its registration paid.
**When** B buys Silver jewellery with a metal value of ₹10,000 (member Purchase).
**Then** B's self income is **₹500** (unchanged). L1 → U1 is **skipped `store_income_locked`, ₹0**. L2 → U2 is **paid ₹100**, and U2's `store_income_unlocked_at` is now set. L3+ are `chain_too_short`.
**When** U1's 10th direct registers (Plan E, payment confirmed).
**Then** U1 is unlocked at that moment, before any store sale.
**When** one of U1's directs is later cancelled (9 qualified again) and B buys another ₹10,000.
**Then** L1 → U1 is **paid ₹200**: the unlock is for life.
**Store Profit:** store owner O's sponsor chain is S1 → S2. S1 has 3 qualified directs (O included) and S2 has 10. A ₹10,000 Silver sale at O's store gives O **₹200** (unchanged), **no row** for S1 (locked, lapsed), and S2 **₹25** (0.25%, Sponsor Level 2).
**Regression:**
- a rule version without the key (or with 0) pays every level as before and records no unlock;
- a walk-in sale's Store Owner income is unchanged;
- `earnings:verify` errors when a locked member was paid, or an unlocked member's level was skipped or missing, judged by `store_income_unlocked_at` against the sale time.

### 40. Repurchase on EMI — booking, approval and payments (NEW 30-09-2026 — user decisions, DOMAIN_LOGIC.md §16.13, T-185a)

**Given** silver ₹350/g with 0% making, a store piece "Silver Anklet" (100 g, quantity 2), and a member M (sponsor S1 → S2; directs gate off; Silver Level rates L1 5%, L2 2%).
**When** the Store Admin requests a Repurchase on EMI for M with **10 EMIs**, and Super Admin approves.
**Then:**
- the total value is 100 × 350 = **₹35,000**;
- principal ₹3,500 × 10, with maintenance 1% of what is still remaining: ₹350, 315, 280, 245, 210, 175, 140, 105, 70, 35;
- **EMIs are ₹3,850, 3,815, 3,780, 3,745, 3,710, 3,675, 3,640, 3,605, 3,570, 3,535** (total ₹36,925);
- a `store_repurchase` schedule is created, with EMI #1 `due` today and the rest monthly;
- the piece's stock goes 2 → **1**.

**When** M pays EMI #1 (₹3,850, cash approved). **Then** Level Income is **S1 ₹192.50, S2 ₹77**. There are no Purchase/Repurchase rows, no Store Profit rows, and no Pair entries. M's plan schedule is untouched.
**When** M then pays all remaining EMIs. **Then** the amount is **₹31,500** (35,000 − 3,500), and the booking becomes `completed`.
**With 20 EMIs** instead: principal ₹1,750; EMI 1 = 1,750 + 350 = **₹2,100**; EMI 20 = 1,750 + 17.50 = **₹1,767.50**.
**Guards to test:**
- a second store EMI request for M while one is pending or active is refused;
- a Purchase, a walk-in customer, a piece of another store, an out-of-stock piece, or an EMI count other than 10/20 is refused;
- a Store Admin cannot approve (Super Admin and the company Admin can, like other booking requests, T-173);
- a cancel needs a message and leaves stock unchanged;
- an overdue store EMI holds M's earnings (scenario 38).

### 41. Repurchase on EMI — automatic break at 3 overdue EMIs (NEW 30-09-2026 — user decisions, DOMAIN_LOGIC.md §16.13, T-185b)

**Given** the 10-EMI booking above. M paid EMI #1 (₹3,850) and EMI #2 (₹3,815); EMI #2 was paid on a day when silver was **₹400/g**. EMIs #3, #4 and #5 then become overdue.
**When** the daily EMI job marks the 3rd one overdue.
**Then:**
- the booking is `broken`, EMIs #3–#10 are `cancelled`, and the piece's stock is back up by 1;
- the principal paid is 3,500 × 2 = **₹7,000** (the ₹665 of maintenance is excluded);
- the silver owed is 7,000 ÷ 400 = **17.500 g**;
- M no longer has an overdue EMI, so any earnings held because of it are released;
- the Level Income already paid on EMIs #1–#2 is unchanged.

**If** nothing was paid, the booking breaks with nothing owed.

### 42. Repurchase on EMI — handing over the piece, or the silver after a break (NEW 30-09-2026 — user decisions, DOMAIN_LOGIC.md §16.13 point 4, T-185c)

**Fully paid piece.** **Given** the 10-EMI booking of scenario 40 (100 g silver at a locked ₹350/g, 0% making, so the metal value is ₹35,000), with every EMI paid (`completed`), and a GST setting of **3%**.
**When** the Store Admin hands the piece over.
**Then:**
- a store sale is recorded: type `repurchase`, metal value ₹35,000, making ₹0, subtotal ₹35,000, **GST ₹1,050, total ₹36,050**, `prepaid_amount` **₹35,000**, so **₹1,050 is collected at delivery**;
- the piece's stock does not change (it was already held at approval);
- a restock owed of 100 g / ₹35,000 is created, and the booking is `delivered`;
- there are no Purchase/Repurchase or Store Profit rows.

**Break silver.** **Given** the broken booking of scenario 41: **17.500 g** owed. Today silver is **₹400/g with 10% making**, GST is 3%, and the store has a 20 g and a 15 g silver piece.
**Then** the 15 g piece is refused because it is lighter than 17.5 g.
**When** the 20 g piece is handed over. **Then:**
- metal value 20 × 400 = ₹8,000; making ₹800; subtotal ₹8,800; GST ₹264; **total ₹9,064**;
- `prepaid_amount` = 17.5 × 400 = **₹7,000**, so **₹2,064 is collected**;
- the 20 g piece's stock goes down by 1;
- a restock owed of 17.5 g / ₹7,000 is created, and the booking is `delivered`.

**Regression:**
- a booking in another status, or of another store, cannot be handed over;
- the member can request a new Repurchase on EMI afterwards (the old one is closed);
- `earnings:verify` errors if a handover sale has any income row.

### 43. Wallet payment code, locked email/mobile, 48-hour hold (NEW 08-10-2026 — client request + user decisions, DOMAIN_LOGIC.md §12.2(d), T-215)

**Code.** **Given** a member with ₹1,20,000 in the wallet, registered email `jassi.payer@example.test`, and Plan F (₹50,000 one-time).
- With Wallet chosen and no code → "Enter the 6-digit code sent to your email."; nothing is created.
- **Send code** → the email goes to `jassi.payer@example.test`; the page shows `ja***@example.test`. No SMS while `WALLET_OTP_SMS_ENABLED=false`.
- A wrong code → "This code is wrong or has expired…"; no member, and the wallet is still ₹1,20,000.
- The right code → the new member is active, and the wallet is **₹70,000**.
- The same code again for a second registration → refused; still one new member and ₹70,000.
- **Send code** again within 60 seconds → refused ("Please wait N seconds…"). After 61 seconds it works. With SMS switched on, it also goes by SMS to the registered mobile (template `wallet_payment_otp`).

**Hold.** **Given** Super Admin changes this member's email at 10:00 AM on 08-10-2026.
- A name-only correction does not start a hold.
- Until **10-10-2026 10:00 AM**, the page, Send code and Register all show "Your email or mobile was changed recently. Wallet payments are available again after 10-10-2026 10:00 AM." Nothing is created.
- After that time, a wallet registration works again with a new code.
- A mobile-only change starts the hold too.

**Locked contact.** A Member or Store Admin who sends a different email on Settings → Profile gets "To change your email or mobile number, please visit the GoldWave office." The email stays the same, and a name-only save still works. A Super Admin can still change their own email.

**Regression:** cash and GPay/UPI assisted registrations need no code. A Store Admin's store-wallet registration (A07) needs no code.

### 44. Payout Hold (NEW 16-10-2026 — client requirement, DOMAIN_LOGIC.md §2.3, T-231)

**Given** member M has ₹5,000 in the wallet and a pending payout request of ₹2,000 (₹2,000 held, so ₹3,000 available).
**When** Super Admin applies a Payout Hold with the reason "KYC under review" (Customer ID typed, password re-entered).
**Then:**
- The ₹2,000 request becomes `cancelled`, and ₹5,000 is available again.
- M can still log in.
- A new payout request of ₹1,000 is refused with a "withdrawals are on hold" message.
- Paying an assisted registration from M's wallet is refused.
- A joining under M still credits M's Level Income to the wallet as normal.
- The hold is listed with Super Admin's name, the time and the reason.

**When** Super Admin lifts the hold. **Then** M's ₹1,000 payout request is accepted.

**Refused without a change:** applying a hold with an empty reason, or with a wrong Customer ID or password. Any role other than Super Admin gets 403.

### 45. Account Block (NEW 16-10-2026 — client requirement, DOMAIN_LOGIC.md §2.3, T-231)

**Given** member B (wallet ₹8,000, a pending ₹3,000 payout request, an active Booster L1 schedule with month 4 due inside the block) sits in the tree under upline U. B's own sponsor is S.
**When** Super Admin blocks B with a reason.

**Then — login and money:**
- B's open session is logged out on the next request. Password login and OTP login are refused with the "blocked" message.
- The ₹3,000 request is cancelled. The ₹8,000 stays in the wallet.

**During the block** a new member N joins under B (B is N's sponsor and placement parent):
- **Level Income:** B's level is recorded `skipped / member_blocked`. U's levels above B are paid as normal.
- **Pair:** no Pair entry is created for B. U gets their Pair entry as normal.
- **Booster:** B is not evaluated for qualification. U is.
- **Booster payout:** B's month-4 payout is marked `skipped` on its date, and B's wallet stays ₹8,000.
- **Draw:** B is not grouped or drawn. If N wins a draw, the upline benefit for B is skipped.
- **EMI:** Super Admin uses **Record Cash EMI** on B's Member Detail page, and B's next installment becomes paid. When B's plan is fully paid, B's product is still released. (Since T-242 the button is also shown for a member who is not blocked — see `EmiScheduleTest` "T-242".)

**When** Super Admin unblocks B (B also had a separate Payout Hold, and "Also lift the Payout Hold" stays ticked). **Then:**
- Both restrictions end, and B can request a payout again. With the box unticked, the Payout Hold would stay.
- B can log in.
- B's month-5 Booster payout is paid on its date.
- The next joining under B credits B as normal.
- Nothing from the block period is ever paid.

### 46. Editing a plan never changes an existing member (NEW 18-10-2026 — user decision, DOMAIN_LOGIC.md §3.3, T-237)

**Given** member M joined Silver Prime (B) at ₹3,000 × 10, with a Current Rate Booking weight of 100gm. M has paid 2 EMIs (₹6,000) and is on Future Rate. Today's silver rate is ₹350/gm with 0% making (the seeded rate).
**When** Super Admin edits Silver Prime to ₹2,000 × 12 with a weight of 66gm.
**Then:**
- M's 8 unpaid installments are still ₹3,000 each, and M's schedule still has 10 EMIs.
- M's Membership Plan page shows "₹3,000 × 10 months".
- **Booking at the Current Rate** uses M's own 100gm and 10 EMIs. Total = 100 × 350 = ₹35,000; remaining = 35,000 − 6,000 = ₹29,000; 8 pending EMIs; first EMI = 29,000 ÷ 8 + 1% of 29,000 = 3,625 + 290 = ₹3,915. It does **not** use 66gm or 12 EMIs: with those it would be 66 × 350 = ₹23,100, with 10 pending.
- After that booking, a Super Admin **revert** puts the unpaid installments back to **₹3,000**, not ₹2,000.
- A new member N registering on Silver Prime gets ₹2,000 × 12 and a 66gm booking weight.
- The plan name change (if any) shows for both M and N.
- `membership_plan_changes` has one row: who, when, before {3000, 10, 100} → after {2000, 12, 66}.

**Plan Off:** Silver Prime switched Off → it is not offered on `/join` or the assisted registration pages; posting its id is refused with a validation error; M's EMIs and plan page are unchanged. Switching off the Daily Dummy Entries plan is refused.

### 47. Adding a plan (NEW 18-10-2026 — user decision, DOMAIN_LOGIC.md §3.3, T-237)

**Given** plans A–H exist and the active rule version has `pair_qualification_emis` = {A: 6, B: 2, C: 2, D: 1}.
**When** Super Admin adds "Silver Mini", Silver, EMI, ₹500 × 24, weight 50gm, Pair EMIs 4, Draw EMIs 4.
**Then:**
- The plan gets code **I** and appears in the Silver dropdown on `/join`.
- A new rule version is published with `pair_qualification_emis.I = 4` and `draw_eligibility_emis.I = 4`, while every other value is carried forward unchanged.
- A member who joins on I and has paid 4 EMIs is Pair-qualified; with 3 paid they are not.

**When** Super Admin adds "Gold Max Direct", Gold, Direct, ₹2,00,000. **Then** it gets code **J**, no rule version is published, and its member is Pair-eligible on registration.

**Refused without a change:** an EMI plan without its EMI count, weight, Pair EMIs or Draw EMIs; an amount ≤ 0; changing code, type or metal (the fields are not accepted); any role other than Super Admin (403).

### 48. Latest draw winners on the home page (NEW 24-10-2026 — user decision, DOMAIN_LOGIC.md §8.4, T-239)

**Given** no draw has ever been held. **Then** `/` sends `latest_draw` = null and the Winners section and its header link are hidden.
**Given** sponsor S has 10 directs, all in one group. Last month's draw (month 1) was won by one of them, and this month's draw (month 2) was won by another, D.
**Then** `/` shows only this month (label "October 2026" style): one card for D with full name and Customer ID, Group no., "Draw 2 of 20", "Silver Jewellery · worth ₹20,000", "Drawn on DD-MM-YYYY", and "Upline also won: S's name (S's Customer ID)". Last month's winner is not shown.
**When** the sponsor did not receive the benefit (fewer than 10 directs), the card names no upline.
A visitor who is not logged in sees "Past draw results are available to members" with Member Login and Join Now.

### 49. Upline Earnings trace (NEW 24-10-2026 — user decision, DOMAIN_LOGIC.md §12.3, T-238)

**Given** A ← B ← X (Sponsor/Direct chain), all Plan E. Level 2 needs 4 qualified directs, and A has 1. X's ₹20,000 registration is calculated at the seeded rates: L1 5%, L2 2%.
**Then** `/super-admin/upline-earnings?member=X` shows:
- B, Level 1: ₹1,000, Paid.
- A, Level 2: ₹400, **Held** ("Waiting for qualified directs").
- Levels 3–12: 10 rows **Skipped** ("No upline at this level", no receiver).
- Totals: paid ₹1,000, held ₹400, skipped 10.

**And** X won a draw and B received the Sponsor benefit (Silver Jewellery ₹20,000). B gets a "Draw Prize (Sponsor)" row, and B's summary shows 1 prize.
**And** X's payment created a consumed Left entry for B (milestone 1) and an unused Right entry for A. These show as "Pair made" and "Pair pending", with no amount. In total there are 15 rows.
**Filters:** status = Held → only A's ₹400 row, while the totals still cover everything. Type = Pair Entry → 2 rows.
**Binary-only upline:** add a Pair entry from X's payment for BIN, who is not in X's Sponsor chain. The summary still lists 2 receivers, `pair_only_count` = 1, the pair-entry total is 3, and there are 16 rows.
**Store purchase:** at a store owned by O, with Purchase rates self 2% / L1 1% and store-owner 2%, X buys a ₹10,000 silver item. The page then shows:
- Self ₹200, Paid. X is listed first in the summary as "Self".
- B's Level 1: Skipped ("Store income not unlocked …", T-183).
- Store Profit: one row, O "Store owner" ₹200 on base ₹10,000.

**Search:** "uet-x" (any case) opens X. "UET-" lists the 3 matching members. **Access:** the company Admin gets 403.

### 50. Registering 11 IDs at once (NEW 26-11-2026 — user decisions, DOMAIN_LOGIC.md §3.4, T-251)

**Given** sponsor S (GWL05) whose Left place is empty, plan "Gold Rise Lite" ₹2,500 × 20, and `max_ids_per_person` = 11.
**When** P registers on `/join` with sponsor GWL05, side Left, Number of IDs 11, GPay/UPI with one Ref ID.
**Then:**
- One user P and 11 pending members exist, none with a Customer ID yet.
- ID 1 sits at S-Left with sponsor S. IDs 2–11 have sponsor ID 1 and sit at: ID1-L, ID1-R, ID1-L-L, ID1-L-R, ID1-R-L, ID1-R-R, ID1-L-L-L, ID1-L-L-R, ID1-L-R-L, ID1-L-R-R.
- One payment batch of ₹27,500 (11 × ₹2,500) with the Ref ID, and 11 payments of ₹2,500 linked to it. Payment Approvals shows one row "11 IDs × ₹2,500 = ₹27,500".
**When** Super Admin approves it. **Then** the 11 IDs get the next 11 Customer IDs in order, each has 20 installments with the first paid, and each fires its own income (ID 1 earns Level 1 on IDs 2–11's ₹2,500 at the normal rate). The login password is ID 1's Customer ID, and any of the 11 Customer IDs with that password logs in.
**Refused:** Number of IDs 12 ("At most 11 IDs per person"); a Ref ID already used; a rejected batch leaves all 11 pending with no Customer ID.

### 51. Add ID anywhere in the tree (NEW 26-11-2026 — user decisions, DOMAIN_LOGIC.md §3.4, T-251)

**Given** person P has 2 active IDs (GWL20 first, GWL21), and member Q (GWL40, not P's) has an empty Right place.
**When** P, signed in on GWL21, uses "Add ID": count 1, plan Silver Start Direct ₹20,000, parent GWL40, side Right, Cash.
**Then** the new ID sits at GWL40-Right with sponsor **GWL20** (the first ID, not GWL21), and the batch is ₹20,000. After approval it gets a Customer ID, and P's password is unchanged.
**When** P already has 11 IDs (pending ones counted). **Then** "Add ID" is refused. Another member R cannot add an ID for P (403). Super Admin can add one from P's Member Detail.

### 52. Pay EMIs for all IDs together (NEW 26-11-2026 — user decisions, DOMAIN_LOGIC.md §3.4, T-251)

**Given** P has 3 active IDs on ₹2,500 × 20. ID A has paid 3 EMIs, B has paid 2 and C has paid 3. One more ID, D, is on a Direct plan.
**When** P chooses "Pay for all my IDs" with GPay/UPI. **Then** one batch of ₹7,500 covers A's EMI 4, B's EMI 3 and C's EMI 4. D is not included.
**When** it is approved. **Then** each installment is paid and each ID's income runs on its own. **When** it is rejected. **Then** none of the three is paid.
Paying only B's EMI 3 alone still works as today, but not while it is in a combined payment that is waiting.
Test: `tests/Feature/Members/SeveralIdsPart3Test.php`.

### 53. Switch ID, block and unpaid purge (NEW 26-11-2026 — user decisions, DOMAIN_LOGIC.md §3.4, T-251)

**Given** P with IDs GWL20 and GWL21 logs in by OTP. **Then** the dashboard shows GWL20. **When** P switches to GWL21. **Then** the wallet, tree, EMIs and reports show GWL21's own figures. Switching to another person's ID is refused.
**When** Super Admin blocks GWL21. **Then** GWL20 is blocked too, and P cannot log in by either Customer ID or OTP. Unblock lifts both.
**Given** a 3-ID request was made on 01-10-2026 and its cash never came. **Then** all 3 IDs, their payments, the batch and the user are deleted on the run after 01-11-2026. If someone was placed under ID 2, all 3 are kept.
An unpaid "Add ID" of a person with an active ID is deleted alone; the person's other ID and login stay.
Test: `tests/Feature/Members/SeveralIdsPart3Test.php`.

### 54. Change sponsor / side before activation (NEW 28-11-2026 — client via user, DOMAIN_LOGIC.md §3.5, T-252)

**Given** R joins under sponsor S on the Left by mistake and is still payment pending. **When** Super Admin chooses S, Right, with a reason. **Then** R is at the bottom of S's Right side, the change is recorded, and the next Left joining under S takes R's old place. **When** R's cash is approved. **Then** R becomes active on the Right.
**When** Super Admin chooses another active member T, Left. **Then** T becomes R's sponsor, and R goes to the bottom of T's Left side.
**Given** another joining was already placed under R. **Then** the change is refused. An active member, an inactive or unknown Customer ID, or the same place again is refused too.
**Given** a 3-ID request. **Then** choosing ID 2 is refused. Moving ID 1 takes IDs 2 and 3 with it. **Given** an added ID of an existing person. **Then** only its place changes, and its sponsor stays the first ID.
Test: `tests/Feature/SuperAdmin/ChangePendingPlacementTest.php`.

### 55. EMIs due on the 1st, overdue after the month ends (NEW 08-12-2026 — user decision, DOMAIN_LOGIC.md §5 point 7, T-254)

**Given** M joins Plan A (20 EMIs) and is activated on 17-12-2026. **Then** EMI 1 (paid by the registration) shows 01-12-2026, EMI 2 is due 01-01-2027, EMI 3 01-02-2027, … EMI 20 01-07-2028.
**When** the daily job runs on 01-01-2027. **Then** EMI 2 is `due`. On 31-01-2027 it is still `due`, and M's earnings are not held. On 01-02-2027, still unpaid, it is `overdue`, and new earnings are held.
**Reminders:** EMI 2 reminds on 29-12-2026 (3 days before), on 01-01-2027 (due), on 01-02-2027 (overdue) and on 08-02-2027 (7 days later).
**Repurchase on EMI** approved on 20-12-2026: EMI 1 shows 01-12-2026 and is `due` at once, EMI 2 is 01-01-2027. **Leader assigned** on 20-12-2026: EMI 2 is due 01-12-2026.
**Existing data on the deploy (08-12-2026):** an unpaid EMI dated 05-12-2026 that was `overdue` moves to 01-12-2026 and becomes `due` again, and its held earnings are released. An `upcoming` EMI dated 20-12-2026 moves to 01-12-2026 and is `due`. A paid EMI only gets its date moved. An EMI dated 15-11-2026 still unpaid stays `overdue` (01-11-2026).
Test: `tests/Feature/Emi/EmiDueOnFirstTest.php`.

### 56. Member email optional, email/mobile may repeat, OTP by Customer ID (NEW 08-12-2026 — user decision, DOMAIN_LOGIC.md §2.2, T-255)

**Given** upline U (email `u@example.test`, mobile 9876500001) is active. **When** D joins with no email and mobile 9876500001, and E joins with email `u@example.test` and mobile 9876500001. **Then** both registrations are accepted. A member email equal to the Super Admin's email is refused.
**When** E (GWL21) asks for a login code with Customer ID `GWL21`. **Then** the code goes to `u@example.test` and the page says `u***@example.test`. Entering it logs in as E on GWL21 (not U).
**When** D (GWL20) asks for a code. **Then**, with SMS not live, it is refused with the "No email is saved…" message and nothing is sent. With SMS live, the code goes by SMS to 9876500001.
**Forgot password** with `GWL21` → code → new password changes E's login only; U's password is unchanged.
**Wallet payment code** for a payer with no email and SMS off is refused with the "No email is saved for your ID…" message.
Unknown, pending or blocked Customer IDs are refused as before. The staff `/login` form ignores a member who shares the email typed.
Test: `tests/Feature/Auth/MemberEmailOptionalTest.php`.

### 57. Staff delete a not-yet-active ID (NEW 08-12-2026 — user decision, DOMAIN_LOGIC.md §2.2a, T-256)

**Given** P joined today with Cash and is `payment_pending`. **When** the company Admin deletes P with reason "Duplicate entry". **Then** P's member row, pending payment, EMI schedule and login are gone, its tree place is free, and the log has the reason. A member or a Store Admin gets 403.
**Given** a 3-ID request. **When** Super Admin deletes ID 2. **Then** all 3 IDs and their batch are deleted.
**Given** Q paid by GPay/UPI with a Ref ID, still waiting. **Then** delete is refused ("Reject the GPay/UPI payment … first"). **When** the payment is rejected. **Then** delete works.
**Given** someone is placed under R. **Then** delete is refused. An active member is refused.
**Given** active person A adds an ID that is still unpaid. **When** it is deleted. **Then** A's login and first ID stay.
Test: `tests/Feature/SuperAdmin/DeletePendingMemberTest.php`.

## Concurrency Verification (T-020, 15-09-2026)

A separate PHPUnit testsuite, `tests/Concurrency/`, verifies genuine parallel-access safety for the financial critical sections `Docs/TEST.md`'s Risk-based Coverage table calls out by name: Store Wallet deduction (§16.1), Store Inventory decrement (§16.8), and the Booster Payout Processor (§19). It is **not** part of the default `php artisan test` run and never runs against SQLite — see `DOMAIN_LOGIC.md` §21's T-020 pre-coding entry for why (SQLite `:memory:` can't even be shared across two connections, so a real race can't be produced against it; the code's actual `lockForUpdate()` behavior is Postgres-specific). Run it explicitly, against the real dev Postgres database, with:

```
php artisan test --configuration=phpunit.concurrency.xml
```

(a separate configuration file, `phpunit.concurrency.xml`, not a testsuite inside the main `phpunit.xml` — PHPUnit's `<php>` environment block is global to one config file, so the only way to point just this suite at the real Postgres connection without forcing every other suite onto it too is a dedicated file.)

Each test launches several real, separate OS processes (via `Illuminate\Support\Facades\Process::start()`) that race to write the same row before any of them commits, then asserts the database's final state is exactly what the starting balance/stock could support — never an overdraft, never a lost update — using throwaway fixtures created and cleaned up around the test, the same discipline this project already uses for every other manual verification against the real dev database. Payment-webhook double-delivery was considered and deliberately left out of this pass (its idempotency is already enforced by a DB unique constraint, not a `lockForUpdate()` critical section, so it fails safely under a real race regardless) — see `DOMAIN_LOGIC.md` §21's T-020 entry, point 3, for the full reasoning; a small, separable follow-on if ever needed later.

Built and verified non-flaky across 3 repeated runs: `tests/Concurrency/StoreConcurrencyTest.php` (Store Wallet deduction), `tests/Concurrency/StoreInventoryConcurrencyTest.php` (Store Inventory decrement), `tests/Concurrency/BoosterPayoutConcurrencyTest.php` (Booster Payout Processor).

## Manual QA

[TBD / Not applicable until the UI exists] — once pages are built, manual QA should walk the end-to-end workflows in `FLOWCHART.md` (registration, EMI payment, store purchase/repurchase, payout request) in addition to automated coverage.

## Change Rules

Document commands that actually work in this repository, test data/setup assumptions, and known gaps. Never claim coverage that was not run.
