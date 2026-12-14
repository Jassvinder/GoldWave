# Feature Requirements

## Status

- Status: Active
- Last verified: 09-09-2026
- Requirement owner / evidence: Client specification `GoldWave_Claude_instructions.docx` (v2.0), fully migrated into this file and `Docs/DOMAIN_LOGIC.md`. Treat the `.docx` as archival only.

This file is the **page-level** functional spec: what each screen shows and what it must do. Business rules behind these pages (calculations, eligibility, statuses) are documented once in `DOMAIN_LOGIC.md` and linked from here — do not duplicate the rule text in this file.

Estimated UI size: **~40 screens** (Public/Auth 6, Member 18, Admin/Store Owner 6, Super Admin 10), after consolidating Store Owner/Admin operations and moving company-wide controls to Super Admin. Some can be tabs/drawers/modals instead of separate routes — final route count is an implementation choice.

| Area                  | Pages / screens | Notes                                                                                                                 |
| --------------------- | --------------- | --------------------------------------------------------------------------------------------------------------------- |
| Public/Auth           | 6               | Login, registration, payment confirmation, password/account recovery                                                  |
| Member                | 18              | Dashboard, profile, plans, payments, network, income, draw, booster, wallet, reports, support/requests                |
| Admin / Store Owner   | 6               | Assigned-store dashboard, store profile/settings, repurchases/sales, inventory, transactions, store reports           |
| Super Admin / Company | 10              | Company-wide controls, members/network, dummy/direct-entry engine, draw, rates, payouts, stores, audit, configuration |
| System/background     | Not UI pages    | Schedulers, queue jobs, calculation/audit processes — see `DOMAIN_LOGIC.md` §19                                       |

---

## Member Portal — Page Inventory

| #   | Page                          | Main content / actions                                                                                                                                                                                                                                                                                   |
| --- | ----------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| M01 | Dashboard                     | Profile summary, plan, payment/EMI status, income summary, team counts, draw/booster status, alerts. **T-245 (15-11-2026):** right under the welcome line, a top section: **Today's Rates** (Gold and Silver, "₹x / 10 gm", "Rate from DD-MM-YYYY" — the rate in force today from S07) and **Offers & Updates** (the S19 notices running today, offers first, then events, then notices; each with a coloured Offer/Event/Notice badge, title, details and "Till DD-MM-YYYY" when it has an end date). Each card is left out when it has nothing; with neither, the section is not shown. **T-249 (24-11-2026, client via user) — Welcome banner popup:** opens over the dashboard on the **first dashboard visit after every login** (any login method). A refresh, a later visit or Back in the same session doesn't open it again; the next login does. It is the client's "Gold Waves" poster (`Docs/Images/banner.jpeg`) rebuilt in HTML: same dark-and-gold look, with the app logo (`public/Images/Logo.webp`) in place of the poster's GW monogram, and the poster's own jewellery photo (cropped to `public/Images/banner-jewellery.webp`). Top to bottom: "Timeless Beauty… / Lasting Value…", logo, "Gold Waves", "FINE JEWELLERY \| TRUST \| TRADITION \| FOREVER", "Gold that Moves with Your Dreams"; **Gold & Silver Price Today**: the saved S07 rate in force today for Gold and Silver, "₹x per 10 gm", no carat, "Rate from DD-MM-YYYY" (box left out when no rate is saved), next to the 5 poster features; **Lucky Draw Winners · <Month YYYY>**: the latest month on S20, one row per winner sorted by group: Group No., name, Customer ID, prize (section left out when S20 is empty; the list scrolls inside when long); the jewellery photo; "Gold Waves", "Jalbera Road, Sonda, Ambala City, Haryana", "Where Elegance Meets Eternal Value", and the 4 poster promises. Closed with the gold **X** (always visible, top-right), Esc or a tap outside. On a phone it is one column and scrolls inside the popup. Fonts Cinzel, Great Vibes and Playfair Display are self-hosted and load only when the banner opens |
| M02 | My Profile                    | Personal data, Customer ID, account status, locked/one-time fields                                                                                                                                                                                                                                       |
| M03 | Complete Pending Profile      | One-time entry of pending fields (see §"Complete Profile" below)                                                                                                                                                                                                                                         |
| M04 | Change Request                | Submit correction/change request after fields are locked                                                                                                                                                                                                                                                 |
| M05 | Membership Plan               | Current plan, product benefit, plan details. **T-175 (29-09-2026):** the "Book at Current Rate" popup shows today's rate and the total value, but no metal value or making line; the total includes making. **T-167 (28-09-2026):** the "Book at Current Rate" popup shows maintenance as "first month ₹x · ₹y in total" and the new EMI as "₹first first → ₹last last, reduces every month". The Rate card for a Current Rate member shows "EMI (reduces every month): ₹next next → ₹last last". The EMI Schedule page describes Current Rate as EMIs "each a little less than the one before" (`DOMAIN_LOGIC.md` §3.0). The Plan Code (A–F letter) is no longer shown here (T-154 rule). **T-166 (28-09-2026):** the button is **Request Booking at Current Rate**. Its popup is an estimate at today's rate and says the rate and EMIs are fixed on the day Super Admin approves; the button in it reads **Send request**. While a request is pending, the Rate card shows an amber "Current Rate booking requested — sent on DD-MM-YYYY…" notice instead of the button. The EMI Schedule page (M06) shows the same pending notice, or after a cancel a red "cancelled on DD-MM-YYYY" box with Super Admin's message and "You can request again from the Membership Plan page" |
| M05a | My IDs (T-251, 26-11-2026)   | Sidebar: Membership & Payments → **My IDs** (`/member/my-ids`; rules `DOMAIN_LOGIC.md` §3.4). A table of every ID this person holds, first one first: #, Customer ID (+ "First ID" badge), Plan, Sponsor, Placed under ("GWL40 · Right"; "ID 2 · Left" while that parent is a pending ID of the same person), Status (pending IDs also show "₹x · awaiting approval" or "Part of ₹y paid together"). Below it "n of 11 IDs used" (hidden once no ID is left) and **Add ID**, which opens a dialog: Plan, Number of IDs (up to the IDs left), "Place under (Customer ID)" with the member's name shown after leaving the field, Left/Right ("If that side is taken, the ID goes further down the same side"), and the Cash / GPay-UPI payment for the total. The button reads "Add 3 IDs · ₹7,500". After submit the page shows "3 IDs added. They become active once the payment of ₹7,500 is approved on Payment Approvals." When no ID is left, the button is replaced by "This person already holds 11 of the 11 IDs allowed." The same table and dialog appear on Super Admin / Admin **Member Detail** as the card "IDs of this person (n)". |
| M06 | EMI Schedule                  | Installments, due/paid status, pay action                                                                                                                                                                                                                                                                |
| M07 | Payment History               | Payment In transactions                                                                                                                                                                                                                                                                                  |
| M08 | Directs View                  | Personal sponsor/direct network — see §"Directs View" below                                                                                                                                                                                                                                              |
| M09 | Tree View                     | Binary placement tree — see §"Tree View" below                                                                                                                                                                                                                                                           |
| M10 | Level Income                  | 12-level income history + detail; Sponsor/Direct chain levels                                                                                                                                                                                                                                            |
| M11 | Pair/Reward                   | Progress, milestones, consumed/available business, rewards                                                                                                                                                                                                                                               |
| M12 | Income Booster                | Qualification/progress/3-month benefit schedule                                                                                                                                                                                                                                                          |
| M13 | Monthly Draw                  | Groups, search, winners, own draw status                                                                                                                                                                                                                                                                 |
| M14 | Wallet                        | Balance + transaction ledger                                                                                                                                                                                                                                                                             |
| M15 | Payout Request                | Withdrawable balance, configurable minimum, payout request and status                                                                                                                                                                                                                                    |
| M16 | Payout History                | Payout request/status, payment mode, references and payment history                                                                                                                                                                                                                                      |
| M17 | Reports                       | Own downloadable reports                                                                                                                                                                                                                                                                                 |
| M18 | Notifications/Support         | System notifications + request/status tracking                                                                                                                                                                                                                                                           |
| M19 | Register a New Member (T-153) | Assisted Registration — same form as public `/join` (sponsor code typed in, not auto-filled), plus a **Wallet** payment option funding a _different, new_ member's registration from this member's own wallet balance (`DOMAIN_LOGIC.md` §12.2(b)); Cash/Online still work exactly as on the public form. **T-162 (28-09-2026):** a **Your Registration Link** card at the top shows the member's permanent link (`/join?ref=<random code>`, `DOMAIN_LOGIC.md` §2.1) with a **Copy link** button. Opening that link shows the public join page with this member already filled in and locked as sponsor, plus "You were invited by …". The new person fills in their own details and pays. An unknown code falls back to the normal form with a short notice |

## Admin / Store Owner Portal — Page Inventory

_(Also referred to as "Store Operations" — merged into one role; no separate Store portal exists.)_

| #   | Page                          | Main content / actions                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| --- | ----------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| A01 | Store Dashboard               | Assigned store sales, repurchases, inventory status, owner share, distributions, alerts                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| A02 | Store Profile & Settings      | Assigned store details and permitted store-level settings                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| A03 | Repurchases / Sales           | Record a **Purchase** (member or non-member walk-in — Customer ID optional) or **Repurchase** (member required, Customer ID mandatory); record an **Item Buyback** (primarily non-member — Customer ID or walk-in name+mobile, T-150 23-09-2026); use Store Wallet as payment source; generate invoices; view transaction status. New joining plan-jewellery delivery is a separate, automatic flow (DOMAIN_LOGIC.md §16.10), not a manual transaction type here. **Collect a Pending Cash Payment (T-151):** search a member by Customer ID and settle their pending cash registration/EMI payment instantly from this store's own Store Wallet (`DOMAIN_LOGIC.md` §12.2(a)), no separate Super Admin approval needed. |
| A04 | Inventory                     | Products, stock, stock movements, inventory status. **Restock Shipments (T-152):** any restock this store is owed (`DOMAIN_LOGIC.md` §16.12) — a "Confirm Received" action once Super Admin has marked it sent, adding the item to this store's stock.                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| A05 | Store Transactions            | Transaction details, invoice/reference, member, item/weight/rate/amount, Store Wallet deduction, status, operational history                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| A06 | Store Reports                 | Assigned-store sales, inventory, profit, and distribution reports                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| A07 | Register a New Member (T-153) | Assisted Registration — same as M19, but the Wallet option funds it from this store's own Store Wallet instead of a member's wallet                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| A08 | Repurchase on EMI (T-185a, 30-09-2026) | Sidebar: Repurchase on EMI. The Store Admin enters a member's Customer ID, chooses one piece from **this store's** stock (only pieces with stock ≥ 1), and picks **10 or 20 EMIs**. The page shows an estimate at today's rate (value = metal + making; first → last EMI with 1% declining maintenance). Sending creates a request; Super Admin approves it and locks the rate on that day. Below: this store's last 50 requests with status (waiting, cancelled with message, EMIs running with "x / N paid", fully paid, broken, delivered). **Hand over (T-185c):** a fully paid row has "Hand over piece" (a confirm; the member pays only GST, plus hallmark if added on the bill). A broken row with silver owed has "Hand over X g silver", which offers only silver pieces in stock of at least that weight (the member pays the extra grams, making and GST). Both land on Repurchases / Sales with the amount to collect; "Generate bill" there prints the bill with "Less: paid through Repurchase EMIs" and "Paid at delivery". Rule: `DOMAIN_LOGIC.md` §16.13 |
| H01 | Help / Guide — all portals (T-244, 15-11-2026, client via user) | A **Help / Guide** link in each portal's sidebar opens that portal's own guide inside its own layout: Member `/member/help` (sidebar More), Store `/admin/help` (last item), Super Admin / company Admin `/super-admin/help` (Overview). **The guide text is Hinglish on purpose** (user request, 15-11-2026) — the one exception to "UI copy in English"; headings like "Help / Guide" stay English. Content lives in `resources/js/lib/help-content.ts` as sections → topics (title, short paragraphs, optional numbered steps, and "Kahan milega: Sidebar → page"). A search box filters every topic as you type (title, text, steps, page name); section chips jump to a section; no match shows "… ke liye kuch nahi mila". Topics on Super-Admin-only pages are hidden for the company Admin. **When a feature changes, update its topic in `help-content.ts` in the same change** |

## Super Admin / Company Control Pages

| #   | Page                        | Main content / actions                                                                                                                                                                                                                                                                                                                                            |
| --- | --------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| — | Roles (T-173, 29-09-2026) | Four roles (`DOMAIN_LOGIC.md` §2). **Super Admin** has everything. **Admin** (company) shares this portal and dashboard but **cannot** see Financial Summary, Dummy Entry Settings, Dummy Entry Assignment, Rule Versions or System Maintenance: those sidebar items are hidden for them and the routes return 403. Admin also gets the Super Admin alerts, and logs in on the **Super Admin / Admin Login** tab (email + password). **Store Admin** is the Store Owner (was "Admin"): they log in on the **Store Admin Login** tab and use the store portal. The S02 page is now titled **Store Admins** ("Promote a Member to Store Admin"). A new **Company Admins** card below it lists Admins, and only a Super Admin sees its **Add Admin** form (Name, Email, Mobile, Password). The store portal URLs stay `/admin/…`. **Maintenance** (T-174, Super Admin only, under Settings): a deliberately plain page titled "System Maintenance" with one text link, "Run structure maintenance". Clicking it shows Left / Right / Cancel. Choosing a side inserts an entry directly under the company root, and a short "Done — <Customer ID>" line confirms it. The rules are in `DOMAIN_LOGIC.md` §2. |
| S15 | Company Plan Deliveries (T-171) | Sidebar: Stores → Company Plan Deliveries. **Find member** by Customer ID shows name, plan and metal, the booking type (Current Rate = "rate locked at booking" / Future Rate / One-time), the locked or today's rate per 10 gm, and the entitled weight or committed value. If delivery is not possible it says why ("Delivered after the last EMI — N EMI(s) still to pay", "already been delivered", no rate). Otherwise a form takes **Item**, **Weight per piece**, **Quantity** and the **Hallmarked (HUID)** checkbox (one HUID + charge per piece). A live bill preview shows Metal value, Making (x%), Hallmark charges, Subtotal, GST (y%) and Bill total. **Record delivery & generate bill** opens the bill (ORIGINAL). Below is a **Company Deliveries** table (last 50) with a bill link each. No stock and no income are involved (`DOMAIN_LOGIC.md` §16.2 T-171 note). Super Admin's Store Detail → Recent Sales has a **Bill** column that opens a store's generated bill ("Not generated" otherwise) |
| S14 | Rate Booking Requests (T-166) | Sidebar: Requests → Rate Booking Requests; also a "Current Rate Booking Requests" dashboard card and an alert. It shows a "Waiting for approval" count and one card per pending request: member, plan, requested date, and what approving **now** locks. That is the metal to buy (weight + metal), today's rate per 10 gm, total value (since T-175, 29-09-2026, there is no metal value or making line: making is itemised only on the final bill, but the total includes it), "N paid · M pending today", and "New EMI ₹first → ₹last". **Approve** asks for confirmation ("Buy the metal now"); **Cancel request** needs a message to the member. A request that cannot be approved yet (e.g. an EMI payment awaiting confirmation) shows the reason, with Approve disabled. Below is a **Decided Requests** table (last 50) with member, requested and decided dates, who decided, status, and the cancel message. Rules: `DOMAIN_LOGIC.md` §3.0 T-166 note |
| S16 | Repurchase EMI Requests (T-185a, 30-09-2026) | Sidebar: Requests → Repurchase EMI Requests (Super Admin and the company Admin). One card per pending request: member, store, requested by, piece, and what approving **now** would lock (today's rate, value, first → last EMI, total the member pays, store stock). **Approve** (with a confirm) holds the piece (stock − 1) and creates the EMIs, #1 due today; **Cancel** needs a message the member and the Store Admin see. Below: the last 50 decided requests with their current status. Rule: `DOMAIN_LOGIC.md` §16.13 |
| S13 | Financial Summary (T-172)   | **First version, 28-09-2026. The user allowed assumptions for this page only; review and correct them.** Sidebar: Overview → Financial Summary. An optional From/To filter applies to period figures; balances, jewellery owed and the estimate are always as of today. Sections: **Money In** (paid registration/EMI payments by type, mode and plan metal; store sale money is excluded because the store collects it outside the app) · **Member Earnings** (confirmed wallet credits by category) · **Payouts** (processed gross / TDS / fee / net; pending) · **Balances Today** (member wallets, on hold, store wallets, company wallet, EMIs still to collect) · **Plan Jewellery** per metal (today's rate per 10 gm, entitled / delivered / still owed; the fixed weight owed by Current Rate and one-time plans is valued at today's rate, and Future Rate schedules count their ₹ commitment) · **Store Metal** (grams and ₹ sold and bought back, stock today) · **Draw Prizes** (configured prize value, counted twice when the sponsor also qualifies) · **Estimated Company Position** = collected + EMIs still to collect − member earnings − plan jewellery cost − draw prizes. Not included yet: making/hallmark, GST, and expenses outside the app. **29-09-2026 (user request):** two more lines below the surplus. **"Of which: metal rate change"** = fixed-weight jewellery (Current Rate bookings and one-time plans) at today's rate − the same grams at the rate they were booked or entered at. It is red when metal got dearer and green when cheaper. **"Surplus if metal was bought at booking rates"** = surplus + that effect. The "How this is estimated" box explains that this loss or gain doesn't really happen if the metal was bought on the booking day. Logic: `App\Services\CompanyFinancialSummary` (read-only) |
| S01 | System Dashboard            | Global health, business controls, queues, exceptions. **T-157 (28-09-2026):** the Members card uses the same definitions as Member Management's summary strip, so both pages show one Total Members. Company dummy entries are excluded there and shown in the Dummy Entries card; Pending = payment pending / payment confirmed |
| S02 | Admin Users & Permissions   | Create/manage Admin users and their access boundaries                                                                                                                                                                                                                                                                                                             |
| S03 | Compensation Rule Versions  | Approve/publish rule versions and effective dates. **Password-gated (T-132):** opening the page or publishing needs the Super Admin's own password re-entered within the last 5 minutes. **Max IDs per person (T-251, 26-11-2026):** a number on the Silver tab, below "Repurchase on EMI — overdue EMIs that break it" (default 11, 1–100; `DOMAIN_LOGIC.md` §3.4). If the 5 minutes run out while the form is filled, Publish does not leave the page: a "Your password" box appears above the Publish button with the filled values kept, and the next Publish with the password saves (26-11-2026; mechanism in `ARCHITECTURE.md`). **Level Income — Directs Needed (T-179, 29-09-2026):** a section on the Silver tab, right below the Silver level rates, has one number per level L1–L12. It is the total number of qualified directs a member needs to earn that level (default 2, 4 … 24), and it applies to Silver and Gold alike (`DOMAIN_LOGIC.md` §6). A level skipped for this reason shows `insufficient_directs` in Compensation Audit                                                                                                                                                                           |
| S04 | Daily Dummy Entry Settings  | Daily count, enable/disable, placement mode, generation controls, **EMI plan selector (T-149)** — every generated dummy entry is created on this plan (default Plan A) with installment #1 seeded as an already-paid, silent cash payment (no Cash Payments queue entry, no compensation triggered)                                                               |
| S05 | Dummy Entry Assignment      | Enter leader details into an available dummy entry; converts it into the leader's member identity. **T-149:** also generates the leader's remaining EMI schedule (installment #2 onward), starting fresh at the assignment date regardless of how long the entry sat unassigned — the leader pays every installment from here on themselves, like a normal member |
| S06 | Draw Master Settings        | Group size, monthly prize name/value, draw configuration/history                                                                                                                                                                                                                                                                                                  |
| S07 | Gold & Silver Rate Settings | Gold and Silver rates together on one page, with effective-date history. **T-165 (28-09-2026):** the form takes Metal, Effective From, **Rate per 10 gm (₹)** (1 tola = 10 gm; at most 1 decimal, so the stored per-gram rate is exact) and **Making Charges (%)**, and making is set separately for Gold and Silver because it lives on that metal's rate row. Two "Current Gold / Current Silver" tiles show the latest rate per 10 gm and its making %. The history shows Rate per 10 gm and Making. The rate is stored per gram (÷ 10); every screen shows it as "₹X / 10 gm" (`formatRatePer10g`), including the Membership popup and Rate card, EMI Schedule, Member Detail, store Transactions and invoices. A Current Rate booking's total value is **metal value + making** (`DOMAIN_LOGIC.md` §3.0) |
| S08 | Payout & TDS Settings       | Minimum withdrawal, payout schedule/controls, TDS percentage, payout provider, payout processing settings                                                                                                                                                                                                                                                         |
| S09 | Store Management            | Create/manage multiple stores, assign Store Owners, record jewellery allocation/advance and store status                                                                                                                                                                                                                                                          |
| S10 | Store Wallet Management     | View/credit Store Wallets, record Super Admin top-ups, advance balance, wallet transaction history                                                                                                                                                                                                                                                                |
| S11 | Restock Shipments (T-152)   | Every restock owed to a store (`DOMAIN_LOGIC.md` §16.12) — "Mark Sent" once the jewellery is physically shipped; the store then confirms receipt from its own Inventory page                                                                                                                                                                                      |
| S12 | Company Wallet (T-153)      | Balance + ledger, credited whenever a Member/Store funds an Assisted Registration from their own wallet (`DOMAIN_LOGIC.md` §12.2(b)). **T-163 (28-09-2026):** a **Top Up** card (Amount; optional Description) adds money by hand, recorded as source "Manual Top-up" with "Manual top-up by <Super Admin name> — <description>". The ledger shows a Source column. The balance can never go below zero: any spend goes through `CompanyWalletService::debit()`, which refuses with "Company Wallet balance (₹x) is not enough for ₹y. Top up the Company Wallet first." Nothing spends from it yet |
| S17 | Membership Plans (T-237, 18-10-2026) | Sidebar: Compensation → Membership Plans. **Super Admin only, password-gated** like S03. A save after the 5 minutes keeps the dialog open with its data and asks for the password in a "Your password" box inside it (26-11-2026). The rules are in `DOMAIN_LOGIC.md` §3.3. **Table**, one row per plan: name and code; Silver/Gold and EMI/Direct badges; price ("₹2,000 × 10 months" or "₹30,000 one-time"); booking weight; Pair / Draw EMIs ("On joining" for Direct); members on the plan (the root and dummy entries not yet assigned to a leader are left out; assigned leaders count); and an On/Off badge, plus a "Dummy entries" badge on the dummy plan. **Add plan** and each row's **Edit** open one dialog. Fields: Name, Metal and Type (add only, shown read-only on edit), Monthly EMI or One-time amount, Number of EMIs, Current Rate Booking weight (with the note "Used only when a member books at the Current Rate. It is not shown on registration."), EMIs needed for Pair and for Draw, and "Offered on registration (On)". The dialog shows a live "Total ₹x over n months". An edit shows a blue note: "Changes apply to new registrations only. The n members already on this plan keep their own amount, EMIs and weight. A new name shows for everyone." Unticking On for the dummy plan shows an amber warning, and saving is refused. **History** (newest 100): when, by whom, Added or Edited, and each changed field as "old → new". There is no delete. **S04 Dummy Entry Settings** now lists every active EMI plan from this page instead of a fixed A–D list. |
| S18 | Upline Earnings (T-238, 24-10-2026, user request) | `/super-admin/upline-earnings`. Sidebar: Compensation → Upline Earnings; also an **Upline Earnings** button in Member Detail's Network card. **Super Admin only** (the company Admin gets 403 and sees neither). Rules: `DOMAIN_LOGIC.md` §12.3. Read-only. **Find member** by Customer ID, name or mobile: an exact Customer ID or a single match opens at once; several matches list (first 20) with "Show earnings". **Member card** (ID, name, status, plan, sponsor, "Member details"). **Summary strip:** paid to others, held, skipped count, draw prizes, pair entries. **"Who received what":** one row per receiver, ordered Self, Level 1…12, then anyone outside X's chain (store owner's chain, binary uplines); shows paid, held, skipped, draw prizes, and pair entries ("n (m made a pair)"); the Customer ID links to Member Detail. A binary upline outside X's Sponsor chain who got **only** a Pair entry is not listed here (a deep tree gives hundreds); a line says "+ n more binary uplines got only a Pair entry" with **Show Pair entries**, which filters the list below. **"Every entry":** date, type + relation (Level N / Self / Store owner / Store owner's sponsor Ln / Sponsor (10+ directs) / Binary upline · Left/Right leg), receiver, source (payment or sale #, base × rate), amount (struck through when skipped), status badge + reason. Filters: type, status, from/to date; 50 per page. The totals and summary always cover the member's whole history; the filters narrow only this list. |
| S19 | Dashboard Notices (T-245, 15-11-2026, client via user) | `/super-admin/dashboard-notices`. Sidebar: Settings → Dashboard Notices. **Super Admin and company Admin** (Store Admin and members get 403). A table of every notice: Type badge (Offer/Event/Notice), Title with the first lines of the details, Shows ("Always", "From …", "Till …" or "… to …"), Status (Showing now / Scheduled / Ended / Turned off) and Last changed (date · who). **Add Notice** and the pencil open one dialog: Type, Title (required, 120), Details (optional, 1000), Show from / Show till (optional dates; till can't be before from), "Show this notice" tick (untick hides it without deleting). The bin asks "Delete this notice?" first and suggests unticking to hide it instead. Empty table: "No notices yet. Members see only today's rates until you add one." Rules: `DOMAIN_LOGIC.md` §2.2b |
| S20 | Banner Winners (T-248, 24-11-2026, client via user) | `/super-admin/banner-winners`. Sidebar: Settings → Banner Winners. **Super Admin and company Admin** (Store Admin and members get 403). The draw winners shown on the M01 welcome banner while the client's draw is held outside the system. **Display only:** it does not change Draw Management, wallets or payouts. Table, newest month first, then by group: Month (with an "On banner" badge for the latest month), Group, Winner (name + Customer ID), Prize, Last changed (date · who). **Add Winner** and the pencil open one dialog: Draw month (month picker, defaults to this month), Group No. (1–9999), Customer ID (the name is taken from that member; an unknown ID shows "No member has Customer ID …"; the same member twice in one month shows "… is already listed for this month."), Prize (required, 120). After an add, the dialog keeps the month, group and prize for the next winner of the same draw. The bin asks "Remove this winner?" first. Empty table: "No winners yet. The banner shows today's rates without a winners list until you add one." Rules: `DOMAIN_LOGIC.md` §8.8 |

Super Admin also gets: full Admin Dashboard (see below), Admin Member Management, Admin Compensation Management, Admin Draw Management, and Reports — these are described as their own sections below because they are functionally distinct screens, not because they belong to a separate role.

**Mobile sidebar (all portals, 01-10-2026, user-reported):** on a phone the sidebar opens as a sheet. Tapping any link now closes the sheet and its dark overlay as the new page starts loading (`CloseMobileSidebarOnNavigate` in `components/app-shell.tsx`). Before this fix the page changed underneath, but the sheet and overlay stayed on screen.

**Sidebar toggle icon (all portals, 28-10-2026, user-requested):** the header's sidebar toggle shows a three-line **hamburger** icon (`MenuIcon`) in every state, replacing the panel-with-arrow icon.

**Switch ID (member portal header, T-251, 26-11-2026):** shown only to a person who holds two or more **active** IDs (`DOMAIN_LOGIC.md` §3.4).
- It sits left of the bell and shows the current Customer ID with an ID-card icon.
- The menu lists "Your IDs (n)", each with its Customer ID and plan name, and a tick on the current one.
- Choosing another ID switches every member page to it, opens its Dashboard, and shows "Switched to GWL…".
- Login decides the starting ID: both a Customer ID + password login and an OTP login (asked for by Customer ID since T-255) open that ID.
- A person with one ID sees nothing new.

---

## Registration & Onboarding (Public/Auth)

### Login pages & public home (T-128/T-130, 20-09-2026)

- `/login` (Super Admin tab + Admin/Store tab) has no "Sign up" link, and Fortify's generic `/register` is disabled (404) — Super Admin and Admin/Store accounts are never self-registered; Members join only via `/join`. `/login` and `/member/login` show the GoldWave logo (linking to the home page), not the framework mark.
- **Which login page after logout / an expired session (T-198, 30-09-2026, user-reported):**
  - A guest on any `/member/*` page, or on a shared page such as `/dashboard` when this browser last logged in as a member, is sent to **`/member/login`**. A member who logs out also lands there. Staff (Super Admin/Admin via `/login`, Store Admins via Store ID) keep going to `/login` on expiry and to `/` on logout.
  - The "last door" is a year-long cookie `goldwave_last_portal` (`App\Support\Portal`), set on every login. It only picks the login page and is never used for access decisions.
- **Member OTP login and Forgot password by Customer ID (T-255, 08-12-2026):** on `/member/login` (One-Time Code tab) and `/member/password/reset` the only field is **Customer ID** (typed letters become capitals, placeholder `GWL01`), with the hint "The code goes to the email saved on this ID." (Forgot password adds "No email saved? Ask the GoldWave office to reset your password."). After **Send Code** the page shows "A one-time code has been sent to ja\*\*\*@gmail.com." and the code box says "Enter the 6-digit code sent for GWL01. **Change ID**" (back to the first step). An ID with no email shows the "No email is saved for this Customer ID…" error under the field (DOMAIN_LOGIC §2.2).
- **Member login keyboard order (30-09-2026):** on `/member/login` (Customer ID + Password), Tab from Customer ID goes straight to Password, then the Log in button, and only then the "Forgot password?" link — same explicit `tabIndex` order as `/login`.
- **Login ↔ registration links (T-236, 18-10-2026, user-requested):** below the forms on `/member/login`, after a divider, is "New to GoldWave? **Register here**", which opens `/join`. Below the `/join` card is "Already a member? **Log in**", which opens `/member/login`. Staff `/login` gets no registration link, because staff accounts are not self-registered.
- **Payment step (T-196, 30-09-2026, user decision; rule `DOMAIN_LOGIC.md` §10.0):** one shared chooser (`components/payment-mode-picker.tsx`) on `/join`, both assisted registrations and the EMI page. It offers **Cash** and **GPay / UPI** (plus **Store Wallet** / **My Wallet** on assisted registration). Online appears only when switched on.
  - **Radio options, not buttons (T-223, 15-10-2026, client feedback):** the modes used to be solid buttons, and members thought pressing one would do something. Each mode is now a bordered option with a radio circle, its name and a one-line hint ("Pay at the office or store", "Scan the QR, then add the Ref ID and screenshot", …). Each option is only as wide as its text, and the options wrap onto the next line when they don't fit; on a wide screen all of them sit in one row (same day, user feedback on `Docs/Screenshots/2.png`). The chosen option gets a primary-colour border and a light tint.
  - **GPay / UPI** shows the company QR and UPI ID, with the amount (EMI payments, and since T-217 the chosen plan's amount on `/join` and both assisted registrations). It asks for the **Transaction / UTR Ref ID** and a **Payment screenshot** (both required).
  - **Layout (T-212, 06-10-2026, `Docs/Screenshots/19.png`):** everything is stacked so it fits the EMI dialog:
    1. the QR centred on top (the client's Google Pay card);
    2. a "UPI ID … Copy" row;
    3. "Amount to pay ₹X";
    4. a one-line instruction;
    5. full-width Ref ID and screenshot inputs.
  - The earlier side-by-side layout squeezed the inputs into a narrow column.
  - **Paying from the same phone (T-217, 13-10-2026, user decision in chat).** A member who opened the site on a phone cannot scan a QR shown on that phone. Under the amount the panel now shows:
    - **"Pay with UPI app"** (phones only: Android, iPhone, iPad). It is a `upi://pay` link with the company UPI ID, payee name (`APP_NAME`), INR and the amount filled in, so the phone offers GPay / PhonePe / Paytm and the member only enters the UPI PIN.
    - **"Save QR"** (every device). It saves the QR as a PNG with a white border; on iPhone it opens the share sheet ("Save Image" puts it in Photos). The member then opens GPay → Scan → picks the QR from the gallery.
    - On phones, an amber hint above the inputs: tap Pay with UPI app; if it does not work, Save QR and scan it from the gallery, or pay to the UPI ID.
    - **Known limit:** some UPI apps refuse such links (or warn) when the UPI ID is a personal, non-merchant one, and iPhones do not always open the right app from a `upi://` link. That is why Save QR and the UPI ID Copy row stay as fallbacks. Ref ID + screenshot and the approval flow are unchanged.
  - No payment gateway is used for this mode.
  - On the EMI page, each Pay and "Pay All Remaining EMIs" opens a dialog (`components/emi-pay-dialog.tsx`) with the same chooser. The confirm button reads "Submit ₹X for approval".
  - **After submitting (T-213, 06-10-2026, user-reported).** The installment stays `due` until approval.
    - **While a Cash or GPay/UPI payment waits for approval:** its Status shows an amber **"Awaiting approval"** badge. The Pay button is replaced by "GPay/UPI submitted on DD-MM-YYYY · Waiting for the company to confirm".
    - **If the company rejects it:** the Pay button returns, with "Last payment was rejected — please pay again" under it.
    - The Paid column names the mode (Cash, GPay/UPI, Online, Wallet) instead of the raw code.
    - Before this, the Pay button stayed visible after submitting.
  - The Registration Status page and Payment History show "GPay/UPI".
  - **Registration Status payment line (T-219, 13-10-2026):** readable, e.g. "₹20,000 · Cash · Awaiting approval" (was "₹20000.00 · cash · pending_verification").
  - **Background confirmation (T-229, 15-10-2026):**
    - While an online return or a wallet-funded registration is being confirmed, the status page shows a blue line with a spinner: "Payment received — confirming the membership. This takes a few seconds; this page updates by itself." It refreshes every 3 seconds, and "Pay now" is hidden meanwhile.
    - A wallet-funded registration whose settlement failed shows a red line: "The wallet payment could not be completed. No wallet was charged. Please contact GoldWave to complete this registration."
    - Both assisted registration pages (member and store) now land on this status page after a Wallet payment, instead of a "Registration confirmed for Customer ID …" message. A short wallet balance is refused on the form (Payment Mode error), and no member is created.
  - **Store Sales → Collect a Pending Cash Payment (T-229):** "Collect via Store Wallet" queues the settlement. The row shows **Processing…** with a spinner, and the result refreshes every 3 seconds until the payment leaves the list. A wrong mode, an already-paid payment or a short Store Wallet balance is still refused at once.
  - **A refused submit is never silent (T-219, 13-10-2026, user-reported on `/join`).** On `/join`, both assisted registrations and the EMI Pay dialog:
    - a red "Please fix the following and try again" box above the submit button lists every server error (`components/form-error-summary.tsx`); the forms keep the scroll position on errors (`preserveScroll: 'errors'`) so the box is in view;
    - while the sponsor code is not confirmed, a line under the disabled button says "Enter a valid sponsor code above to continue." (or "Checking the sponsor code…");
    - choosing a plan clears the plan error, and changing the payment mode clears the mode / Ref ID / screenshot errors.
    - Cause of the report: a Ref ID typed under GPay/UPI and then left behind by switching to Cash failed validation while its field was hidden. The server now ignores the GPay/UPI proof for other modes (`DOMAIN_LOGIC.md` §10.0).
  - **Payment Approvals** (sidebar, Super Admin + Admin; the old Cash Payments page) lists Cash and GPay/UPI together. A "Paid by" column shows the Ref ID and a "View screenshot" link, and the strip counts Cash vs GPay/UPI.
    - **Combined payment for several IDs (T-251, 26-11-2026; `DOMAIN_LOGIC.md` §3.4):** shown as **one** Pending row. Payment Type reads "Registration — 11 IDs" (or "EMIs — 3 IDs"), Amount shows the total with "11 × ₹2,500" under it, and Paid by shows the one Ref ID and screenshot. The Review dialog adds a blue box: "One payment for 11 IDs of this person. Approve activates all of them; Reject rejects all of them." (for EMIs: "One payment for the EMIs of 3 IDs of this person. Approve pays all of them; Reject pays none."), with the IDs listed ("New ID 1 · New ID 2 …", or Customer IDs with the EMI number). The Super Admin dashboard's pending count also counts it once. In History each ID keeps its own row with its own amount and "of ₹27,500 paid together" under it; searching by the Ref ID finds them.
    - **Joining place in Review (T-252, 28-11-2026; `DOMAIN_LOGIC.md` §3.5):** for a registration, the Review dialog shows "Joining place: Sponsor GWL01 · Left of GWL07" with the link "Wrong? Change it before approving", which opens Member Detail.
    - **Pending / History tabs (T-226, 15-10-2026, user request):** before this, an approved or rejected payment simply disappeared from the page. Now there are two tabs, **Pending (n)** (unchanged) and **History (n)**. The History tab opens as `?tab=history`, so the link can be shared.
    - **History rows,** newest decision first, 25 per page: Decided (date DD-MM-YYYY and time); Member (name + Customer ID); Payment Type (+ "Submitted DD-MM-YYYY"); Amount; Paid by (Cash, or GPay/UPI with the Ref ID and screenshot; "Collected by STORE" when a store paid it from its Store Wallet); Status (green **Approved** or red **Rejected**, with "by NAME"). A row opens the member's page.
    - **Review before deciding (same day, user feedback: "approve blindly?"):**
      - The Pending table has a **Submitted** date column. A GPay/UPI row shows a small thumbnail of the screenshot next to the Ref ID.
      - The Approve/Reject buttons were replaced by one **Review** button. It opens a dialog with the member, payment, amount (large), mode and submitted date.
      - For GPay/UPI, the dialog shows the Ref ID in large type and the screenshot itself ("Open full size"; a red line when none was uploaded), plus the reminder "Approve only after this Ref ID and ₹X appear in the company bank statement". For Cash: "Approve only after you have received ₹X in cash."
      - **Reject** and **Approve ₹X** are only in this dialog.
      - **After Approve (T-228):** the dialog closes at once and a blue line says "Approval started. It is completed in the background within a few seconds." The row's Review button becomes an **Approving…** badge with a spinner. The list refreshes itself every 3 seconds until the row moves to History. If the approval fails, the row is back to normal, and a "Payment approval failed" alert appears in the bell (`DOMAIN_LOGIC.md` §10.2).
    - **Member page Back button (same day):** Member Detail has a **← Back** button at the top. It returns to the page it was opened from (Member Management, or Payment History with its filters and page), or to Member Management when it was opened directly.
    - **Search and filters:** search by Customer ID, name or UPI Ref ID (case doesn't matter). Filters: Status (Approved/Rejected), Mode (Cash/GPay-UPI), and a decided-from/to date range. Reset clears them. The empty text says whether nothing matches the filters or nothing has been decided yet.
  - **Payment Settings (UPI)** (Super Admin only) sets the UPI ID and uploads the QR image, and shows whether Online is on.
- **Online payment (T-137, 22-09-2026 — switched off 30-09-2026 by T-196):** choosing Online sends the member to our signed checkout page, which opens Razorpay Checkout automatically (UPI/cards/netbanking/wallets); a failed or closed payment leaves a "Pay now" button on the Registration Status page (and the EMI page's Pay button) to retry. Cash is unchanged.
- `/join` and the Registration Status page (after submitting) show the GoldWave logo and name above the card, linking to the home page (T-135, 20-09-2026; status page 21-09-2026). One shared component: `components/public-logo-link.tsx`.
- **Visual weight (21-09-2026, user feedback on Member Management):** the default Badge is now a soft amber tint instead of a solid amber block; an Active status uses the new soft-green `success` Badge variant (Member Management, Registration Status); the shared FilterBar's Search button is the quiet `secondary` button, not the solid primary one.
- **Home page `/` (T-203, 02-10-2026 — replaces the T-130 photo slider; client wanted it more colourful):** a bright, colourful page with no photos (none supplied yet). Sections in order:
  1. Sticky header (logo, section links on large screens, Member Login + Join Now).
  2. Gradient hero with the Super-Admin-editable headline/subtext/CTAs (T-115), three trust points, decorative plan cards and a wave edge.
  3. **Jewellery slider (T-210, 03-10-2026, user request):** gold-jewellery banners with **no text over them**.
     - Rounded and inside the page width, right below the hero: 5:2 on desktop, 16:9 on phones (anchored right, where the jewellery is).
     - Auto-advances every 5 s and pauses on hover or focus. Previous/next arrows, no dots.
     - Images: `public/Images/slider/slide-1…3.webp`, made from the old `Images/hero` PNGs at 1920px (about 400 KB in total). To change them, replace the files and update `JEWELLERY_SLIDES` in `welcome.tsx`.
  3a. **Latest draw winners (T-239, 24-10-2026, user request):** below the slider, header link "Winners". Shows every winner of the **latest calendar month that had a draw** (automatic or manual), one card each, ordered by group:
     - Group no. and "Draw N of 20" on a Silver (blue) or Gold (amber) band, the winner's **full name and Customer ID** (unmasked, user decision), the prize name and value, and "Drawn on DD-MM-YYYY".
     - "Upline also won: name (Customer ID)" only when the Sponsor received the §8.5 benefit; otherwise nothing about the Sponsor.
     - Older months are not public. A logged-out visitor sees "Past draw results are available to members" with Member Login and Join Now.
     - The section and the header link are hidden until the first draw is held.
  4. Why GoldWave, Plans (active `membership_plans`, marketing names, amount × months or one-time, jewellery entitlement, "Join with …"), How it works (4 steps), Member Rewards (ends with "No income is guaranteed").
  5. Stores (active stores, name + location; hidden when there are none), FAQ, Contact + Join band, footer (Member Login and Staff / Store Login).
  - Contact details (phone, WhatsApp, email, address) are edited by the Super Admin on the **Landing Page** screen (same screen as the hero copy). A blank field is hidden; phone, WhatsApp and email are clickable.
  - When real jewellery photos arrive, the hero's decorative cards (`HeroVisual` in `welcome.tsx`) are the place to put them.
- **Legal pages (T-207, 02-10-2026):** public, no login. There are three: `/terms` (Terms & Conditions), `/privacy` (Privacy Policy) and `/refund-policy` (Refund & Cancellation).
  - They share one layout (`components/legal-layout.tsx`): logo header with "Back to home", a gradient title band with "Last updated", tabs between the three pages, and a Contact us block. That block uses the Super Admin Landing Page contact details.
  - The text is fixed in the page components and is not editable in Super Admin. It is a draft written from `DOMAIN_LOGIC.md` and needs a legal review.
  - The refund page states in a red box: **no refunds, no returns, no cancellation for a refund** for plans, EMIs, store purchases or payouts (§0, §16.7). It also explains that a buyback is not a refund.
  - Links: a **Legal** column in the home page footer, and a line under "Continue to Payment" on `/join` ("By continuing you agree to the Terms & Conditions, Privacy Policy and No-Refund Policy", each opening in a new tab).

### Shared-link preview (T-232, 17-10-2026, user-requested)

- When any GoldWave link (for example a `/join?ref=…` registration link) is shared on WhatsApp, the preview shows the **GoldWave logo**, title "GoldWave" and "GoldWave — Gold & Silver Jewellery Membership". It never shows the Laravel logo.
- **T-235 (17-10-2026):** the preview image is `og:image` = `public/Images/og-banner.jpg`. It is a 1200×630 baseline JPEG of about 76 KB: the logo (590px tall) centred on a **white** background. The first version had a dark background, and WhatsApp's square thumbnail (the centre of the banner) showed it as a black box around the round logo. The background cannot be transparent: WhatsApp turns thumbnails into JPEGs, and transparent areas come out black. WhatsApp shows a wide `og:image` as a large, sharp banner. With no `og:image`, it shrinks `apple-touch-icon.png` into a tiny thumbnail that looked blurry even from a 2048px source logo. Keep the banner a JPEG under 300 KB, and bump its `?v=` when it changes. The user confirmed on WhatsApp on 17-10-2026 that the banner shows.
  - History: two earlier `og:image` attempts showed no image at all — the 564px, 238 KB `Logo.png`, then a 400×400, 27 KB JPEG. Whether the second attempt was tested on a link WhatsApp had not seen before is not recorded. If the banner also shows no image, remove the `og:image` tags. WhatsApp then falls back to the small `apple-touch-icon.png` thumbnail, which is known to work.
- The text tags (`og:title`, `og:description`, `description`, etc.) are server-rendered in `resources/views/app.blade.php` for every page, because these crawlers do not run JavaScript.
- **Logo files (T-234, 17-10-2026).** All are made from the user-supplied transparent master `Docs/Brand/GoldWave-logo-original-Transparent.png` (1979×2013, slightly non-square). It is padded, never stretched, onto a square transparent canvas and then scaled down. `GoldWave-logo-original.png` is the same artwork on white, kept for reference. A circle-mask cut-out made from it left a thin white sliver on the right of the ring, so do not use it to make these files. Files: `Images/Logo.webp` (256×256, every logo in the UI; the largest is 64px, so this stays sharp on retina screens), `Images/Logo.png` (1024×1024 transparent master copy), `apple-touch-icon.png` (180×180, also the WhatsApp thumbnail), and `Logo.ico` = `favicon.ico` (16/32/48/64 px). When a logo file changes, bump the `?v=` on every reference (`app.blade.php` and the 6 `<img>` tags). Cloudflare caches images for 7 days, so the same URL would keep serving the old logo.
- WhatsApp caches a preview per URL. A link that was already shared may keep showing the old logo for a while, but newly shared links show the new one.

### Registration page

- Invitation/Sponsor Code input; validated sponsor name displayed directly under the code input.
- Left / Right placement selection.
- Mobile number, email, name, **gender (required — Male / Female / Other, T-122 19-09-2026)**.
  - **Email is optional (T-255, 08-12-2026):** labelled "Email (optional)" with the hint "Your own email. Leave it empty if you have none." (on the assisted pages: "The new member's own email…"). Email and mobile may be the same as another member's. The Super Admin / Admin member edit and the dummy-entry assignment dialog also label email "(optional)". On member Assisted Registration, a payer with no email sees the "No email is saved for your ID…" message in place of the wallet code box (DOMAIN_LOGIC §12.2(d) point 7).
- **Plan choice: two dropdowns, Silver plans and Gold plans (T-211, 06-10-2026, client request; replaces the six plan cards).** The shared `components/plan-picker.tsx` is used on `/join` and on both assisted registration pages (member and admin).
  - Each option shows the marketing name (Silver Start/Prime/Direct, Gold Rise/Elite/Direct; T-154 — the A–F code is never shown) and "₹amount × N months" or "₹amount one-time".
  - **Order (T-253, 01-12-2026, user request):** highest amount first in each dropdown, by the amount shown (the one-time price, or the monthly EMI for an EMI plan), e.g. Gold Elite Direct ₹1,00,000 → Gold Rise Direct → Gold Elite ₹10,000/month → Gold Rise → Gold Rise Lite ₹2,500/month. The "Add ID" plan list uses the same order. One place: the `MembershipPlan::forJoiningForms()` scope. The home page and the Super Admin Membership Plans page keep their own order.
  - A member joins on one plan, so choosing in one dropdown clears the other. The chosen dropdown gets a silver or gold highlight.
  - Inside the open list, the highlighted and selected options use a light silver (slate) or amber (Gold) tint with dark text (06-10-2026, `Docs/Screenshots/18.png`). The theme's teal accent used to make the price line unreadable.
  - **Metal colours (T-214, 08-10-2026, client request):** each dropdown sits in its own panel in its metal's colours, so the two choices look like silver and gold. **Silver:** a light slate-to-zinc gradient panel, a polished-silver round icon, slate border and label. **Gold:** a light yellow-to-amber gradient panel, a polished-gold round icon, amber border and label. The dropdown button, the selected ring, the option highlight and the summary card below use the same metal's colours. Indigo is no longer used for Silver. Dark mode uses deep slate / deep amber versions.
  - Below the dropdowns, a **summary card** for the chosen plan shows: Monthly EMI or Amount, Duration, Total, and You get. For EMI plans that is "<Metal> jewellery worth ₹<total> at the rate on your last EMI", plus a note that a fixed weight comes only from locking the Current Rate after joining (T-220, 14-10-2026, user decision; the plan's weight used to be shown). For Direct plans it is "jewellery of your choice at the current rate". The home page plan cards, FAQ and plans heading use the same wording. It is built from a list of rows (`PlanSummary`), so more plan information can be added there later without changing the dropdowns.
  - Plan details: `DOMAIN_LOGIC.md` §3.
- **Number of IDs (T-251, 26-11-2026; rules `DOMAIN_LOGIC.md` §3.4):** a dropdown below the plan choice on `/join` and both assisted registrations ("1 ID" … up to the Max IDs per person rule value, default 11; `components/id-count-field.tsx`).
  - Above 1, a blue box shows "11 IDs × ₹2,500 = ₹27,500" (once a plan is chosen) and explains that it is one Cash or GPay/UPI payment, that every ID becomes active with its own Customer ID when it is approved, and that ID 1 goes at the chosen side while the others go under ID 1, sponsored by it.
  - Above 1, the payment step offers only Cash and GPay/UPI (a chosen Wallet/Online switches to Cash), and its amount and UPI link use the total.
  - The Registration Status page then shows "Payment: 11 IDs × ₹2,500 = ₹27,500 · …" and a "Your 11 IDs" list ("Pending" until activation, then each Customer ID). When active, the green box says to log in with any of the Customer IDs, that the initial password is the first one, and to use Switch ID.
- Order/payment summary.
- **Registration Status page welcome (T-236, 18-10-2026, user-requested):** every registration (public `/join`, member- and store-assisted) ends on this page. Its card opens with a gold gradient header:
  - an icon (party popper when active, check while pending, cross when cancelled);
  - "Welcome to GoldWave, {member name}!" ("Hello, {name}!" when cancelled);
  - one line: active → "Your membership is active — we're glad to have you in the GoldWave family."; cancelled → "This registration was cancelled. Please contact GoldWave for help."; otherwise "Thank you for joining us. Your registration has been received.";
  - the plan name as a chip.
  - Below the header are the existing Status, Customer ID and Payment rows and the state messages. When active, a green box says to log in with the Customer ID (the initial password is the Customer ID) and has a **Go to Member Login** button. The layout is mobile-first: the title wraps long names, and the button is full width on phones.
- Payment mode: Online or Cash (cash registrations stay inactive until Super Admin confirms and activates — `DOMAIN_LOGIC.md` §3.1, §10.2).
- Terms/consent area (if the company later requires it).
- Continue to payment / submit registration action.

Business logic for this page: `DOMAIN_LOGIC.md` §3.1 (validation, placement, activation), §4.3 (binary placement algorithm).

### Complete Pending Profile (M03)

Shows the Pending Fields form (PAN Card, Aadhaar Card, Profile Photo, Bank Account Details, Passbook/Cancelled Cheque, Address). Submittable once; locks after first submission. See `DOMAIN_LOGIC.md` §13.

### Change Request (M04)

Lets the member submit a correction request (reason + new value) for a locked field, and shows request status with old/new value. Approval workflow: `DOMAIN_LOGIC.md` §13.

---

## Notifications — bell and Notifications pages (T-140/T-141, 22-09-2026)

**Bell (every portal's header):** an icon with a red unread-count badge (9+ when large; hidden at 0). Click → a compact panel: "Notifications" title with **Mark all as read**, the 6 latest items (category icon, bold title while unread, one-line body, "2 hours ago"), an unread dot, "You're all caught up" when empty, and a **View all notifications** link. Clicking an item marks it read and opens its target (e.g. Cash Payments, the EMI Schedule). Works on phone width.

**Notifications page** (Member `/member/notifications`, Super Admin `/super-admin/notifications`, Admin/Store Owner `/admin/notifications` — one shared layout): title + "N unread" and **Mark all as read**; **category tabs** — All, Payments, Requests, EMI Reminders — each with its unread count, a tab only appears once that category has items; an **Unread only** checkbox; the list (icon, title, body, time as "2 hours ago" with the DD-MM-YYYY date on hover/title, a **View** button, and **Mark as read** for unread ones — no whole-row click); pagination (15 per page); helpful empty states ("No unread notifications", "Nothing here yet — new payment requests will appear here").

**What produces notifications:** _Super Admin:_ cash payment awaiting approval (registration or EMI), profile change request, payout request, bank details to verify, **Current Rate booking request** (T-166; bell + email + SMS). _Member:_ cash payment approved/rejected, change request approved/rejected, EMI due reminders (3 days before, on the due date, overdue), **Current Rate booking approved/cancelled** (T-166, with Super Admin's message). **SMS (28-09-2026, user decision):** SMS is really sent only once a provider's API credentials are added and enabled in `.env`. Until then every SMS, including an unimplemented `SMS_DRIVER` value, is written to the log with a warning and never breaks OTP or a notification. A provider is not expected for about 6–12 months. Rules: `DOMAIN_LOGIC.md` §21 "Notifications, SMS and reminders".

## Wallet payment code and locked email/mobile (T-215, 08-10-2026)

Rules: `DOMAIN_LOGIC.md` §12.2(d).

- **M19 Register a New Member, Wallet chosen:** below the wallet note, a **Verify with a one-time code** box shows "We will send a 6-digit code to <masked email>" (e.g. `ja***@gmail.com`) and a **Send code** button. After sending: "Code sent to <masked email>. It is valid for 10 minutes.", a 6-digit code input, and the button becomes **Resend code** with a 60-second countdown. **Register** stays disabled until 6 digits are typed. A wrong or expired code shows under the code input and nothing is created. During the 48-hour hold, the box shows the hold message instead of the Send code button, and Register is disabled for Wallet.
- **The email** is titled "Your GoldWave wallet payment code". It says the code approves paying a new member's registration (their name and plan, when known) from your wallet. It also says: if you did not start this, do not share the code, and change your password.
- **Settings → Profile:** for a Member or Store Admin, the email field is read-only, with "To change your email or mobile number, please visit the GoldWave office." Super Admin and company Admin can still edit their own email.
- **Member Profile page (M02):** under Email and Mobile, the same "visit the office" line. There is no Request change button for them.
- **Super Admin / Admin Member Management edit** is unchanged. It is the only place a member's email or mobile changes.

## Member Profile — requesting a change (T-143, 22-09-2026)

Every locked field on the Profile page (PAN, Aadhaar, address, profile photo, bank details) has a small **Request change** button. It opens a dialog with the right inputs for that field (text / photo upload / the four bank fields) and a reason, and files the same Change Request as the M04 page; the Super Admin is notified. A field that already has a pending request shows a "Change requested" badge instead of the button. The profile photo (or the gender placeholder) is shown at the top of the page, a green banner confirms a submitted request, and "View my change requests" links to the tracker (M04).

## Inventory of request-type flows (kept current — 22-09-2026)

| Request                                                    | Who → who                 | Status                                                                                                                           |
| ---------------------------------------------------------- | ------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Profile Change Request (locked fields, incl. bank details) | Member → Super Admin      | Built (M04; also from the Profile page, T-143)                                                                                   |
| Payout Request                                             | Member → Super Admin      | Built (M15 / Payout Requests queue)                                                                                              |
| Cash payment approval (registration or EMI)                | Member → Super Admin      | Built (Cash Payments queue; notified, T-141)                                                                                     |
| Bank details verification                                  | Member → Super Admin      | Built (verified on Member Detail; notified, T-141)                                                                               |
| Pending Profile Fields (one-time)                          | Member → system           | Built (M03)                                                                                                                      |
| Revert a Current Rate booking                              | Member → Super Admin      | Member contacts the Super Admin outside the app; Super Admin reverts on Member Detail. **Candidate:** an in-app "request revert" |
| Support / help request                                     | Member → Super Admin      | **Candidate, not built** (M18 is titled Notifications/Support but only notifications exist)                                      |
| Store Wallet top-up request                                | Store Owner → Super Admin | **Candidate, not built** (today Super Admin tops up on their own)                                                                |
| Repurchase on EMI (T-185a)                                 | Store Admin → Super Admin | Built (A08 → S16; Super Admin notified on every channel; member and Store Admin notified of the decision) |
| Dummy entry assignment / other admin-side requests         | —                         | none                                                                                                                             |

## Membership Plan Page (M05) — Book at Current Rate (T-116, 20-09-2026)

- Plan details as before. **The jewellery weight is shown only after the member has booked at Current Rate**; on Future Rate no weight appears.
- A member whose EMI schedule is on Future Rate with at least one unpaid installment sees a **"Book at Current Rate"** button. It opens a popup with plan, metal + fixed weight, today's rate, total value, EMIs paid / amount paid, remaining value, pending EMIs, maintenance, the new EMI amount and the total still to pay; The popup carries a red-highlighted warning — "You can't revert this. If you book by mistake you will have to contact the Super Admin, and you must do it before you pay your next EMI." (20-09-2026 user request). Confirm applies it, Cancel closes it. The button disappears once booked; the member cannot undo it — only a Super Admin can (see Member detail). Rule and worked numbers: `DOMAIN_LOGIC.md` §3.0.
- The Join page no longer has a Rate Booking choice (every EMI plan starts on Future Rate).

## Member EMI Page (M06)

**Auto-debit is intentionally not built (22-09-2026).** Every installment after the registration one is paid by the member (Online via Razorpay, or Cash approved by Super Admin). Reminders (bell + email + SMS) prompt the member before and after each due date. Auto-debit is recorded as a possible future capability in `DOMAIN_LOGIC.md` §5.

- Selected plan and total commitment; rate-booking state (Future Rate, or Current Rate booked on a date with the locked rate/weight and the new EMI).
- Installment number, due month/date, amount, status.
- Paid date, payment reference, payment mode.
- Pending/paid/failed indicators.
- Pay installment action for online payment.
- Cash payment request/record where enabled.
- Eligibility indicator for compensation rules.
- **Pay for all my IDs (T-251 part 3, 28-11-2026; rules `DOMAIN_LOGIC.md` §3.4):** a card at the top of the EMI page, only for a person with 2+ active IDs.
    - It shows "n EMIs" and the total. **Pay for all my IDs** opens the payment dialog (Cash or GPay/UPI only) with a table of Customer ID, EMI #, due date (DD-MM-YYYY) and amount, plus the total. The button reads "Submit ₹X for approval".
    - After submit: "Payment of 3 EMIs (₹7,500.00) (Cash) submitted — awaiting approval by the company." While it waits, the card shows "Waiting for approval: Your payment of ₹7,500.00 for 3 EMIs (submitted DD-MM-YYYY) is waiting for the company to confirm it."
    - With fewer than 2 EMIs to pay it says "None of your IDs has an EMI to pay right now." or "Only GWL21 has an EMI to pay right now. Switch to that ID and pay it in the schedule below."
    - Payment Approvals shows it as one row "EMIs — 3 IDs".
- **Pay All Remaining EMIs (T-184, 30-09-2026):** a card above the schedule, shown while any EMI is unpaid.
    - It shows the number of EMIs left and the amount to pay now.
    - On Current Rate it also shows "without maintenance — you save ₹x".
    - It has the same Online / Cash choice as a single EMI.
    - While any payment is pending, the button is replaced by a note saying which payment is waiting.
    - After a full payment is made, the covered rows show the same paid date, reference and mode.
    - Payment History and the Super Admin Cash Payments list show it as "Full payment — N EMIs".
    - Rule: `DOMAIN_LOGIC.md` §5 point 9.
- **Repurchase on EMI (T-185a, 30-09-2026):** below the plan schedule.
    - While the request waits, an amber note names the piece, store and EMI count.
    - A cancelled request shows a red box with the message.
    - Once approved, a "Repurchase on EMI" card shows the piece, the store, and the locked rate and date, with its own installment table. The Pay action appears on the next due EMI, the same as the plan.
    - A "Pay All Remaining Repurchase EMIs" card is shown (principal only, with the maintenance left out).
    - When every EMI is paid, a green note says the piece is ready to collect at the store.
    - The overdue notice at the top covers store EMIs too.
    - Rule: `DOMAIN_LOGIC.md` §16.13.

Business logic: `DOMAIN_LOGIC.md` §5, §6, §7.3.

**Backend + minimal working page shipped in T-005** (`resources/js/pages/member/emi.tsx`, `Member\EmiController`): full schedule listing, status badges, and the Online/Cash Pay action for the single next-due installment (§5 item 8 — no skip-ahead). **Completed in T-015:** paid date/payment reference/mode columns, and the Pair/Reward eligibility indicator (completed installments vs. the plan's `pair_qualification_emis` threshold, §7.3) — both deferred at T-005 since Level Income/Pair eligibility rules didn't exist yet. **T-241 (15-11-2026):** when the earliest unpaid EMI is not due yet, its row shows an outline **Pay in advance** button (popup title "Pay EMI #n in advance", "Not due yet — due DD-MM-YYYY"). After it is paid, the next EMI gets the button, so a member can pay ahead one by one (§5 item 8).

---

## Directs View (M08)

- Header always shows the **logged-in member's** Name and Customer ID; stays constant through all navigation.
- Below the header: logged-in member's personal direct members, rendered as a tree diagram — the Selected Member card at top, one vertical connector down to a horizontal trunk, one vertical connector from the trunk into each direct's card. When there are more directs than fit one row, they wrap into additional rows, each row connected to the one above by a stub dropping from that row's own center (not a fixed display cap — every direct remains reachable).
- Clicking a Direct Member card navigates to that member's own Directs View (a real page visit, so it lands in browser history) — recursive, to any depth.
- **Back button** returns to the previous view via browser history — this retraces whatever path (clicks or search) the viewer actually took.
- **Go to Root button (T-123, 19-09-2026)** sits beside Back and jumps straight to the logged-in member's own Directs View in one step (a plain link, not a history walk). Hidden for a viewer with no own member record (Super Admin).
- **Search box**: look up any Customer ID; resolves only if that Customer ID is within the viewer's own downline (same rule as recursive navigation — a Customer ID on a different, unrelated leg is rejected exactly like an unknown one, never revealed as "exists but not visible"). Super Admin's search is unrestricted.
- **Same chrome as Tree View (T-118, 19-09-2026):** header, Back/Search, zoom (+/−/Reset) and click-drag pan viewport are identical to Tree View — both pages render inside the one shared `NetworkDiagramShell` component; only the member cards/diagram differ.
- Sponsor/Direct relationships only — never Binary Position.
- Super Admin can open this view for any member.

Full behavioral rule: `DOMAIN_LOGIC.md` §4.1. (Back button and search added 13-09-2026, live UI iteration — not in the original client spec, decided directly with the user; see `Docs/TASKS.md` T-004.)

## Tree View (M09)

- Header always shows the logged-in member's Name and Customer ID; stays constant through navigation.
- Logged-in member starts as Root; Left/Right placement branches shown below, connected by the same trunk-line pattern as Directs View (vertical stub from parent → horizontal line spanning Left/Right centers → vertical stub into each child/Empty slot).
- Clicking any node makes it the Selected Member; that member becomes the new Root with its own branches (recursive) — implemented as a full re-root page visit rather than a separate in-place-expand interaction (see `TreeController`'s docblock for why one interaction satisfies both "becomes the new Root" and "each child can be expanded").
- **Depth (T-118, 19-09-2026):** the Root and 3 generations below it are loaded per view (up to 15 cards; raised 2 → 5 on 19-09-2026, then set to 3 the same day because 5 made the tree too wide/unreadable); deeper members are reached by clicking a node to re-root.
- Zoom (+/−/Reset buttons; zoom-out down to 20%, lowered from 50% on 19-09-2026 so the wider tree fits), pan (click-drag) supported on the diagram. On touch screens (T-247, 19-11-2026): one finger pans; two-finger pinch zooms (20%–200%) around the point between the fingers, which stays under the fingers; lifting one finger continues as a pan without a jump. +/− zoom around the viewport centre. A drag or pinch that ends on a member card does not open that card. Same behaviour on Directs View (shared `NetworkDiagramShell`). Cards are compact (w-40 since T-208; w-48 before) and sibling columns tightly spaced for the same reason (Tree View got too wide after the T-119 card redesign).
- **Back button** and **Customer ID search** — same behavior and downline-only restriction as Directs View above.
- **Go to Root button (T-123, 19-09-2026):** same button/behavior as Directs View, landing on the logged-in member's own Tree View root.
- **Node cards (T-119, 19-09-2026, per `Docs/Screenshots/TreeView.png`):** circular avatar — own uploaded photo, else gender placeholder (male blue / female pink), else the male/default placeholder for "other" or unset gender (never a bare icon — 20-09-2026) — plus bold full name, Customer ID, and "Sponsored by : <name>". A small red dot at the card's top-right corner = inactive member (status not `active`). The identical card is used in Directs View (one shared `MemberNodeCard` component, data from `AppSupportNetworkNodeCard`).
- **Cards are rectangular; only the avatar inside is a circle (T-119, 19-09-2026) — no circular nodes.**
- **Compact card redesign (T-208, 02-10-2026; supersedes the T-119 layout above, per `Docs/Screenshots/MemberCard.png`).** The client found the old card too big, so size had to be as small as possible. Changes:
  - **Size:** about 160 × 60 px (was 192 × ~72).
  - **Layout:** white card with a gold border and rounded corners. Left side: the round, gold-ringed avatar, with the **Customer ID in a small gold chip under the avatar** (the user's change to the mockup). The Customer ID is **never truncated** (28-10-2026): the avatar column widens to fit the full ID and the name side truncates instead. Right side: the name (one line, full name on hover), "👤 Sp: <sponsor name>", and the member's **Left / Right Binary team size** as two small badges, "L n" and "R n".
  - **Kept from before:** the avatar rules and the inactive red dot.
  - **Where:** the same card in Tree View and Directs View. Tree View's Empty slot was shrunk to the same size.
  - **Data:** the L/R numbers are the same leg totals as the Team strip. They come for every card on the page from **one** batched query (`NetworkNodeCard::forMany` → `MemberNetworkSummary::forMany`), never one query per card. Tree View also now loads both children of a node in one query, instead of one query per side.
- Binary Position/Placement only — never Sponsor/Direct.
- Super Admin can open this view for any member.

Full behavioral rule: `DOMAIN_LOGIC.md` §4.2. (Back button and search added 13-09-2026, live UI iteration — see `Docs/TASKS.md` T-004.)

---

## Level Income (M10)

12-level income history and detail view, showing the source payment and amount per level. Calculation rule: `DOMAIN_LOGIC.md` §6.

**On hold (T-186, 30-09-2026, user decision):** income held because the member has too few qualified directs is listed in a separate **On hold** card below the history. Each row shows the level, from whom, the date, the amount and a "Needs N directs (M more)" badge. The card text states the member's current qualified directs and the held total, and the page header shows "On hold: ₹X" next to Total earned. The card is hidden when nothing is held. A released row moves to the history, where its Date is the release date with "Held from DD-MM-YYYY" underneath. Super Admin → Compensation Audit can filter on status `held`. **T-193 (30-09-2026):** the On hold card's header also shows a highlighted **Total on hold ₹X** box with the number of entries.

## Pair/Reward (M11)

Progress toward the next milestone and consumed vs. available business (Left/Right), plus **one milestone table** — # / Milestone (name) / Left / Right / Min Directs / **Reward / Date** (T-124/T-125, 20-09-2026). Reward and Date are filled once that milestone is actually achieved (Date = the month-end evaluation date that credited it, DD-MM-YYYY) and show "—" otherwise; there is no separate Reward History list. The 15 milestones have names (default ladder, T-154 25-09-2026: Starter, Builder, Achiever, Performer, Leader, Champion, Master, Premium, Platinum, Diamond, Crown, Royal, Imperial, Supreme, Maharaja), stored as a `name` in each `pair_milestones` rule value and editable by Super Admin on the Rule Versions page; an unnamed milestone displays as "Milestone #n". **Directs (T-178, 29-09-2026):** the Min Directs column is the **total** qualified directs that milestone needs (default 2, 4, 6 … 30). The next-milestone box shows "needs N qualified directs — you have X". A qualified direct is active, and an EMI direct counts only after its Pair qualification EMIs are paid (`DOMAIN_LOGIC.md` §7.3). On Rule Versions, the Pair milestone column is titled "Total Directs". The `#` (milestone number) is always shown alongside the name — unlike the 6 membership plans, 15 names alone don't make relative ranking obvious. Rule: `DOMAIN_LOGIC.md` §7.

**Where the team is counted (T-156, 28-09-2026, user-requested):** a member saw "123L / 47R unused" against a team of 443 (275L / 168R) with no way to tell where the rest went. The page now has a **Where Your Team Is Counted** card that puts every Binary Position downline member on each leg into exactly one row (Left / Right columns), and the rows always add up to the team size: **Used in milestones** (consumed entries) · **Unused — counting toward the next milestone** · **Not yet eligible — EMI qualification pending** (active EMI-plan members who haven't paid their plan's `pair_qualification_emis` count yet) · **Not active** and **Company placeholder positions** (unassigned dummies; both rows are shown only when non-zero) · **Total team**. Below that, an **EMI qualification pending — by plan** table shows plan name, "Counts after N paid EMIs", and Left / Right. The milestone table gained an **Entries Used** column (L / R consumed by each achieved milestone, from `pair_entries.consumed_for_milestone_no`). The next-milestone box also says how many more unused entries are still needed per side. The logic lives in `App\Services\PairPoolBreakdown`, which is read-only and display-only; its team total uses the same subtree as `MemberNetworkSummary`.

**Member Dashboard's Pair/Reward card:** replaced on 30-09-2026 — see "Member Dashboard (M01)" below.

## Member Dashboard (M01) — cards explain themselves (30-09-2026, user-requested)

A member (GWL01) saw Wallet ₹14,500 next to an "Income Summary" of ₹9,000 with no way to tell which incomes each figure held. The old card counted only Level + Purchase/Repurchase income, and Pair/Reward showed only entry counts, never the money earned. The fix:

- Every card has a one-line plain-language **description** under its value. The shared `StatCard` now takes optional `description`, `breakdown` (label/amount rows, zero rows greyed) and `footer` props. The Admin and Super Admin dashboards are unchanged.
- **My Earnings** section comes first, with three itemised cards:
  - **Total Income Earned** — the total of every income credited to the wallet, listed as Level Income · Pair/Reward · Income Booster · Purchase/Repurchase Income · Store Profit Share. It is read from confirmed wallet-ledger credits, so it always equals what reached the wallet. An amber **"Earned, not yet in your wallet"** note lists held Level Income (waiting for the direct-member requirement, links to Level Income) and earnings held for an overdue EMI (links to EMI), each only when non-zero.
  - **Wallet Balance** — Total income credited − Withdrawn (Payouts) − Used for member registrations. If a Payout request is in progress, it adds a note with the reserved amount.
  - **Pair/Reward Income** — the ₹ earned from Pair/Reward as the headline, then Milestones achieved · Entries ready for next milestone (L/R) · Entries already used · Team members not yet eligible.
- **My Membership & Team** section: Membership Plan (EMI or one-time), EMI Installments Paid ("X of Y" + remaining), Direct Members, **Total Team** (T-194: total with Left team / Right team rows, links to Tree View), Income Booster (active levels), Monthly Draw — each with its description.
- **Income Booster card amounts (01-10-2026, user-requested):** under "n levels active", one row per qualified level, e.g. **Level 1 · 2 of 6 months — ₹10,000.00**. The amount is the Booster income that level has actually paid (paid payout schedules only). A **Total received** row appears when there is more than one level.
- **T-194 — team numbers everywhere:** Directs View and Tree View show a **Total Team** strip (Direct Members · Left · Right) between the toolbar and the diagram, for the member being viewed. All three pages use `MemberNetworkSummary::teamCounts()`, so they always agree. The Left/Right totals are the whole Binary downline, and include unassigned company placeholder entries, the same as Income Booster counts them.

## Income Booster (M12)

Current direct count, current total team size, qualification status per booster level, start date, active month number, monthly benefit, paid/remaining benefit history, qualification progress. Rule: `DOMAIN_LOGIC.md` §9.

## Monthly Draw (M13) / Admin Draw Management

Member view: group dropdown/list, selected group's member list, search by Customer ID, columns (Sr. No., Customer ID, Name), draw status and winner display, winner history for previous draws, slot-machine animation on live result.

Admin view: draw cycle/date, group size configuration, generated groups, eligible member count per group, winner, prize item/value, upline benefit result, execution status/timestamps, manual review/reconciliation screen.

**Draw Management explains its numbers (30-09-2026, user-requested):** two groups both showed "Eligible remaining: 200" next to a larger member total, and the page gave no way to tell who was in which group. Now:

- A **How members are grouped** card at the top says that eligible members are grouped in Customer ID order, N per group, and that a group forms only when N are waiting. It shows three figures: **In draw groups**, **Waiting for the next group** (eligible, not grouped yet — "X more needed to form Group #n"), and **Not yet eligible** (active EMI members short of their plan's Draw EMIs). These use `GenerateDrawGroups`' own eligibility rule.
- Each group card title shows its **Customer ID range** (e.g. "Group #1 · GWL01 to GWL200"). The subtitle shows size · formed on DD-MM-YYYY · the 20-month cycle's start month ("September 2026", no longer shown as a misleading 01-MM-YYYY date). The card shows three figures: **Still in the draw** (X of size = members who haven't won yet), **Winners so far**, and **Draws held** (X of 20, with the number of draws left). Below them is a **Draw results** list.

**Prizes (30-09-2026, user decision, `DOMAIN_LOGIC.md` §8.3):**

- **Draw Settings (S06)** has a **Monthly Prizes** section with two rows: a Silver prize for Months 1–15 and a Gold prize for Months 16–20 (Prize Item + Prize Value ₹). Saving publishes a new rule version. The defaults are Silver Jewellery ₹20,000 and Gold Jewellery ₹25,000.
- **Draw Management:** each group card shows a **Next draw · Month n: prize · ₹value** line, with a badge saying whether it is the "Default silver/gold prize" or "Set for this group". Each result shows its **Prize**.
- **Member Monthly Draw:** the Winner History table has a **Prize** column.
- **Winners per month** (Draw Settings, default 1): each group's monthly draw picks that many winners, and each gets the prize.
- **Draw Management → each group card → "Set prize for a month":** Month (only months not drawn yet, labelled Silver/Gold), Prize Item, Value ₹ and Winners. It overrides the default for that group only. Prizes already set are listed on the card.
- **Reconcile is now shown as "Mark as Verified".** The statuses read "Awaiting verification" / "Verified", and a help line says what the button does. The note placeholder reads "prize handed over at store".
- **Member Monthly Draw page (30-09-2026, user-requested):** two tables side by side (stacked on mobile). The left table, **Still in the Draw (n)**, lists Customer ID and Name, with search. The right table, **Winners (n)**, lists Month (with the date), Winner (Customer ID + name, and a "You won!" badge) and Prize (item + ₹ value).
- **T-200 (30-09-2026):**
  - The page header reads **Monthly Draw · Group #n** with "GWLa to GWLb · N members · Draw x of 20 held", the next draw's prize and the status. A group chooser appears only for members in more than one group.
  - "Still in the Draw" explains its number: "195 of 200 members are still in the draw — 5 have already won and left the draw."
- **Upline benefit made visible (T-199, 30-09-2026, user-requested):**
  - **Super Admin Draw Management:** each result with an upline benefit shows a highlighted amber row: badge **Upline benefit**, Sponsor ID (name) and the prize.
  - **Winner's group, Winners table:** under the winner, "Sponsor GWLxx also received this prize", or "You (their Sponsor) also received this prize".
  - **Sponsor's Monthly Draw page:** an amber card **Upline benefits you received (n)** above everything, with Draw (Group # · Month, date), Your direct who won, and Prize. It appears even when the sponsor is in no group.
  - **Member Dashboard, Monthly Draw card:** rows for **Draws won** and **Upline benefits received**, plus a "Latest upline benefit: prize — your direct GWLxx won the draw" note.
  - **01-10-2026, user-requested:** each win also has its own row, "Won · Group #n, Month m — Silver Jewellery · ₹20,000.00".
- **Manual draw (T-221, 15-10-2026, client request; rule in `DOMAIN_LOGIC.md` §8.4):**
  - **Draw Settings:** a first section, **How the Draw is Held**, has a checkbox **Automatic draw on the 15th at 12:00 PM**. Its help line changes with the setting. Off: "the draw is held in person; enter the drawn Customer IDs on Draw Management".
  - **Draw Management, automatic draw off:** a blue notice at the top explains the steps. Each active group card has a blue row "Month n draw held? Enter the Customer ID(s) drawn." with an **Enter draw result** button.
  - **The dialog:** it shows the group, month and prize, and one Customer ID field per winner. The fields suggest the IDs still in the draw. Under each field, the member's name appears in green, or "Not in this group's draw" / "Entered twice" in red. **Save result** is enabled only when every field is valid. The dialog warns that a saved result can't be changed.
  - **After a draw:** the card says "This month's draw is done. The Month n result can be entered from next month."
  - **Result rows:** the winner's name is shown next to the Customer ID. The line under it reads "Drawn automatically on DD-MM-YYYY" or "Manual draw · entered by NAME on DD-MM-YYYY".
  - **Member pages:** no change. A manual result shows exactly like an automatic one.

Rule: `DOMAIN_LOGIC.md` §8.

## Wallet (M14)

Balance + transaction ledger (see `DOMAIN_LOGIC.md` §12 for ledger fields). **T-126 (20-09-2026):** the ledger is paginated (15 per page, newest first by default), has a search box (category words, description, status — the member's own entries only) and sortable Category / Description / Date / Amount (signed) / Status column headers; clicking a header sorts descending first, then flips.

**Payout rows (T-155, 28-09-2026):** a payout's ledger entry is the wallet hold created when the request is submitted, and its stored description/status never change wording. So that a member can tell what actually happened, the ledger shows it from the linked payout request + transaction instead (display only — the stored row is untouched): pending → **On Hold** "Payout request #N — on hold, awaiting processing"; confirmed → **Paid** "Payout #N paid via {method} to {bank} ••{last 4} (ref {reference})"; reversed → **Released** "Payout request #N {rejected|cancelled|failed} — amount released back to wallet". Searching for "on hold", "paid" or "released" finds these rows.

**Request Payout button (28-09-2026, user-requested):** the Wallet header card has a **Request Payout** button that links to the Payout page (M15) — members naturally look for withdrawals on the Wallet page, so it is reachable from there as well as from the sidebar.

## Payout Request (M15) / Payout History (M16)

**Cancel (T-147, 22-09-2026):** a member may cancel their own still-`pending` payout request from the Payout History table (releases the wallet hold, no transaction row is created, status becomes `cancelled`); the Super Admin may also cancel it from the Payout Requests queue. Neither is available once the request has moved past `pending` (processed/failed/rejected/already cancelled).

**Payout flow made visible end to end (T-195, 30-09-2026, user-reported: "GWL01's request never reached Super Admin"):** bank verification **stays mandatory** (user decision). Cause: GWL01's bank details were never verified, so the form was hidden and no request was created.

- **Member Payout page:** while the bank details are unverified, an amber box explains that payout requests open after verification. It also says the member will be notified, and gives the ₹min–balance range. Once verified, the form shows **Amount (₹min to ₹available)** with a free amount input (min/max set on the field), a **Full balance** button, and a line saying the amount is held until processed and TDS/fee come off at payment. The server refuses below the minimum or above the available balance, with a clear message.
- **Super Admin/Admin Payout Requests:** a **Bank details waiting for verification (n)** section above the queue lists Member, Bank ···last4, Submitted date, Wallet and an **Open member** button. Verification itself stays on Member Detail.
- **Verifying bank details notifies the member** ("Bank details verified" → links to Payout).
- **Bank Proof on Member Detail (T-206, 02-10-2026):** next to Bank Verified, a **View proof** link opens the member's latest uploaded passbook/cheque in a new tab, so the Super Admin/Admin can check it before pressing Verify. It shows "—" when no proof was uploaded. Like the Payment Approvals "View screenshot" link, the file is private and opens only for a logged-in Super Admin/Admin.

- Available balance, withdrawable/eligible balance, withdrawal amount input.
- Minimum payout request enforcement (default ₹500, Super Admin configurable).
- Monthly payout history: amount, mode, reference, date, status (Pending / Processed / Failed / Cancelled).
- Bank/beneficiary information where required.

**Super Admin Payout Requests page — Payout History (T-155, 28-09-2026):** the page previously listed only `pending` requests, so a processed/rejected/failed/cancelled payout disappeared from the Super Admin's view entirely. It now keeps the pending queue (Cancel / Reject / Process) at the top, a summary strip with Processed / Rejected / Failed / Cancelled counts, and a **Payout History** section below listing every request that has left `pending` (newest decision first), filterable by All / Processed / Rejected / Failed / Cancelled. Each row shows request #, member, requested amount (plus Net / TDS / Fee for processed ones), method + reference + beneficiary bank/account + batch reference from the transaction snapshot, requested date, decided date and who processed it, and the status. The pending queue's "Verified" bank date is shown in DD-MM-YYYY (it was printed raw as YYYY-MM-DD).

Rule: `DOMAIN_LOGIC.md` §11.

## Reports (M17)

Own downloadable reports — see the "Reports" section below for the full report catalog.

## Notifications/Support (M18)

System notifications plus request/status tracking (profile change requests, cash payment status, etc.).

---

## Admin Dashboard — What Appears

- Total members and active/pending members.
- New registrations / today's entries.
- Payment In summary: paid, pending, failed.
- EMI due/overdue summary.
- Level/Pair/Booster income generated.
- Payout pending/processed summary.
- Upcoming/last draw status.
- Daily company-direct dummy entry status.
- Store sales/profit/distribution summary.
- Alerts for cash payments, profile change requests, large-value payouts.

### Admin quick actions

Add/manage member (where permitted), review cash payment, review profile-change requests, process payout, open draw management, manage products/rates/GST/TDS settings, manage stores/allocations/Store Wallets, open reports, open compensation/audit logs.

---

## Admin Member Management

### Member list

**Who is listed (T-209, 02-10-2026, user-reported):** every real member, **including a company dummy entry once it is assigned to a leader** (from the daily dummies or a Maintenance insert). The company root and still-unassigned dummies are left out.
- Before this fix, an assigned leader could log in but was missing from this list, its counts and the CSV export, because the filter checked only `is_company_dummy`.
- The same rule (the `Member::realMembers()` scope) drives this page's list, stat cards and export, and the Super Admin Dashboard's Members card.

Customer ID, name, mobile/email, plan, sponsor, placement, status, join date. **Rows are not clickable (T-134, 20-09-2026):** each row has an "Actions" column with an Eye (view) icon that opens the member detail — the same applies to the Store Management and Store Wallet Management lists. Search by Customer ID/name/mobile. Filter by plan/status/date/sponsor. Pagination/export.

**Network columns (T-129, 19-09-2026):** Position (Left/Right of <parent Customer ID>, or Root), Directs (Sponsor-based count), and Team (total, with Left / Right in brackets — the Binary Position downline). A "Store Owner" badge marks a member whose own user owns a store, and a "Store Owners only" filter lists exactly those members. Team counts are computed for the visible page only, in one query. Filtering by "has a Store Owner somewhere in their team" is deliberately not offered here (it would need a recursive query per member on every list load) — it lives on Member Detail instead.

### Member detail (bank details verification, T-146, 22-09-2026)

When a member's bank details are not yet verified, "Bank Verified" shows "Not verified" with a **Verify** button — clicking it sets `member_bank_details.verified_by`/`verified_at`, which is required before that member can submit a payout request. Re-clicking once already verified is a no-op.

### Member detail

Profile and one-time field state; membership plan and product benefit; sponsor/direct relation; a **Network card (T-129)** — sponsor, position (Left/Right of parent), directs, true total team with Left-leg and Right-leg counts each split active / inactive / unassigned-dummy, whether this member is a Store Owner, the Store Owners inside their team (with store name and leg, linking to each), and "View Directs" / "View Tree" buttons that open the existing Directs/Tree views for this member (the old "team size" figure, which only counted immediate placement children, was removed); EMI schedule/payment history; income history; wallet/ledger; payout history; draw history; booster history; store-profit history if applicable; audit/activity history.

**EMI rate booking (21-09-2026):** the EMI card shows the schedule's rate state (Future Rate, or Current Rate with the locked rate/weight, booking date and EMI), a **"Revert to Future Rate"** button when a revert is allowed (booked from the Membership page and no EMI paid since — otherwise the reason it is not allowed is shown), and the booking/revert history (who, when, reason). The button opens a dialog with a mandatory reason. Rule: `DOMAIN_LOGIC.md` §3.0.

Security: sensitive financial/profile changes require appropriate authorization and create audit records (`SECURITY.md`).

### Member Restrictions (T-231, 16-10-2026 — client requirement; rules in `DOMAIN_LOGIC.md` §2.3)

- **Page "Member Restrictions"** (sidebar under Members, Super Admin only, `/super-admin/member-restrictions`):
  - **Finding a member:** a **Customer ID** box with **Find**. It shows the member card: name, status, wallet, pending payout requests, and the current state ("No restriction", red "Blocked since DD-MM-YYYY", amber "Payout Hold since DD-MM-YYYY"). It has a **View member** link and the action buttons: **Put on Payout Hold / Lift Payout Hold** and **Block account / Unblock account**. The company root shows a note instead of buttons.
  - **Every action opens a dialog.** It lists in plain words what will happen (e.g. "N pending payout requests will be cancelled"), and asks for a **Reason** (at least 10 characters), the **Customer ID typed again** and **your password**. The confirm button stays disabled until the reason and the Customer ID are right.
  - **Unblock dialog:** when a separate hold exists, it shows **"Also lift the Payout Hold"**, ticked by default.
  - **"Restricted now" table:** member, state badges and wallet, with a **Manage** button that loads that member.
  - **"History" table:** the last 100, newest first. It shows Started (date, time, by), Member, Restriction, Reason, and Ended (date, time, by, why) or "In force". A row opens the member.
- **Member Management:**
  - A red **Blocked** and/or amber **Payout Hold** badge under the status.
  - A new filter: Any restriction / Restricted / Blocked / Payout Hold.
- **Member Detail:**
  - A red (blocked) or amber (hold) banner at the top, with **Manage restrictions** for Super Admin.
  - A **Restriction History** card.
  - **Change Sponsor / Side (T-252, 28-11-2026; rules `DOMAIN_LOGIC.md` §3.5):** Super Admin only, and only while the member is not active yet. The button sits in the Network card header. For an added ID it reads **Change Place**.
    - The dialog has "Sponsor (Customer ID)" ("Place under (Customer ID)" for an added ID) with the member's name shown after leaving the field, Left/Right (the other side is preselected), a required Reason and **Move member**. A stale password is asked inside the dialog.
    - When the member can no longer be moved, the dialog shows only the reason: someone joined under it, or it is a later ID of a combined payment ("Change the first one (…); the rest move with it").
    - After the move the page shows "Moved: sponsor GWL01, Right of GWL07." The Network card lists every change under "Sponsor / side changes": old → new, date DD-MM-YYYY, by whom and the reason.
  - **Delete ID (T-256, 08-12-2026; rules `DOMAIN_LOGIC.md` §2.2a):** Super Admin and company Admin, only while the member is not active yet. A red **Delete** button sits in the header next to Edit / Reset Password.
    - The dialog says what goes: "This deletes the registration of <name>: its pending payment, EMI schedule and login. This cannot be undone." For a combined request: "This request has n IDs. All n are deleted together." For an added ID of an active person: "Their login and other IDs stay."
    - When it cannot be deleted, the dialog shows only why (GPay/UPI waiting → reject it on Payment Approvals first; someone placed/sponsored under it).
    - Otherwise: a required Reason, the password when stale, and **Delete permanently**. Afterwards the page goes to Member Management with "Deleted n pending ID(s)."
  - The EMI card has **Record Cash EMI** (T-242, 15-11-2026: for any active member with an unpaid EMI, Super Admin and company Admin; before, only while blocked). It opens a dialog ("EMI #n · ₹X · due DD-MM-YYYY", or "in advance, due …" for a not-yet-due EMI) with "Cash received — record ₹X". Extra lines appear when the member already submitted a payment for that EMI ("Recording it here approves that payment") and when the member is blocked ("they earn nothing from it"). It settles in the background, like an approval.
- **Several IDs (T-251 part 3, 28-11-2026):** a hold or block, or its lifting, covers every ID of the person. The message after it adds "The same applies to the other n IDs of this person."
- **Member side:**
  - The login form shows "Your GoldWave account is blocked. Please contact GoldWave." A blocked member who is signed in is signed out on the next click.
  - Under a hold or a block, the Payout page shows "Withdrawals from your wallet are on hold. Please contact GoldWave." instead of the request form. Assisted registration shows the same message on the Wallet option.

---

## Admin Compensation Management

### Configuration page

Level percentages L1–L12; pair value per eligible joining; reward milestone thresholds/rewards; pair qualification requirements; booster thresholds/benefits/duration; effective date/version of each configuration.

### Earnings Verification page (22-09-2026)

Super Admin → Compensation → **Earnings Verification**. One button, **Run verification**, re-calculates every earning (Level Income, Purchase/Repurchase, Store Profit Distribution, Pair entries and Pair/Reward, Booster payouts) from the original payments, store sales and member tree and compares it with what was credited, plus wallet-ledger and wallet-balance integrity. Result: a green "All earnings match their source events" banner, or a red "N differences found" banner; one card per check with how many items were checked, **Passed / N errors / N warnings**, and (expanded automatically when there are errors) the list of findings — the payment / sale / member concerned and what was expected versus stored. Warnings are things that can legitimately differ (a beneficiary's status changed after the payment). Read-only — it never changes or corrects anything. Same engine as `php artisan earnings:verify` (which exits 1 on any error). Limits: Booster qualification and Monthly Draw eligibility/winners are not re-derived.

### Calculation audit page

Source event/payment; member/Sponsor chain beneficiary; rule version; level/rate; calculated amount; eligibility status/reason; created timestamp; reversal/reference if applicable.

Best practice: compensation rules should be versioned, and historical transactions stay tied to the rule version active when they were calculated (`DOMAIN_LOGIC.md` §22).

---

## Store Pages (A01–A06 / S09–S10)

### Store list / management page (Super Admin)

Store ID/name, owner, contact/location/status, total sales, profit eligible for distribution, store status active/inactive, actions (view/edit/sales/reports), Store Wallet balance, jewellery allocation/value, advance amount credited to Store Wallet.

### Store detail page

**Owner & password controls (T-133, 20-09-2026):** the "Reassign Owner" dropdown has its Reassign button directly beside it; pressing it opens a "Confirm your password" popup — the Super Admin's own account password is required for every reassignment. Reassigning auto-generates the new owner's Store password and shows it once (T-117's force-reset rule stays). A single "New / Reset Store Password" control (auto-generate or type one; shown once) replaces the two earlier password controls.

Store profile, owner details, sales summary, profit summary, distribution summary, recent sales/transactions, beneficiary/upline distribution history, jewellery allocation/value and advance, Store Wallet balance and wallet ledger, top-up history, Store Wallet payment deductions.

**Inventory (T-145, 22-09-2026):** an "Add Inventory" button opens a dialog (item name, metal, weight, quantity, price, an optional description — `DOMAIN_LOGIC.md` §16.5) and the current item-wise stock is listed below it. Works for a brand-new store or an existing one, at any time — the Super Admin is not asked to allocate inventory only during store creation. Adding the same item/metal/weight/price again increases that row's quantity instead of creating a duplicate.

**Store Owner dropdown (Create Store / Reassign Owner):** lists only `role=admin` users who do not yet own a store. If it is empty, a hint links to Admin Users so the Super Admin can promote a member first — this is expected once every existing Admin already owns a store, not a bug.

### Sale entry / transaction page

Sale date/time, store, invoice/order/reference, customer/member if applicable, sale amount, cost/expense if used, calculated profit, distribution status, transaction type (New Sale / Purchase / Repurchase), Customer/Member ID, item name, item weight, applicable rate, GST/tax amount per Super Admin configuration, total invoice amount, payment source (Store Wallet where applicable), Store Wallet deduction reference, invoice actions (Print, Share via WhatsApp). **T-161 (28-09-2026):** the Store Sales form offers only Cash / Other as the payment source; the Store Wallet option was removed (user decision, `DOMAIN_LOGIC.md` §16.2). Older sales still show their recorded source and deduction reference. **T-160 (28-09-2026):** each Recent Sales row's invoice number is a link to a standalone printable invoice page (`/admin/sales/{sale}/invoice`, no portal sidebar). The page shows the store name, location and contact, the invoice no. and date, "Billed to" (member name + Customer ID, or "Walk-in customer"), the transaction type and payment source, and an item line with metal, weight, qty, rate and amount, followed by Amount / GST / Total. It has a **Print** button (the browser's print dialog, which also offers Save as PDF; buttons are hidden in print) and a **Share via WhatsApp** button. Share opens `wa.me` with a text summary of the invoice, and the store picks the recipient inside WhatsApp. A store can open only its own invoices; another store's sale returns 404. Not yet included: a store GSTIN (none is stored) and an activity-log entry for print/share (§16.3). **T-169 (28-09-2026):** the Sales form no longer has Rate, Sale Amount or GST inputs. The store chooses an inventory item, or a custom item with Metal and Weight per piece, plus Quantity and Payment Source. A **locked price preview** then shows "Metal (w g × q at ₹X / 10 gm)", "Making charges (x%)", Subtotal, "GST (y%)" and Total, with "Calculated automatically at today's rate — it cannot be changed". The submit button stays disabled until a price can be calculated, and a missing rate shows "No gold rate has been set yet…". The server re-prices on submit (`DOMAIN_LOGIC.md` §16.2 T-169 note). The invoice shows Metal value, Making (x%), Subtotal and GST (y%). On Super Admin's Store Detail, **Add Inventory** has no Price input; it shows "Set automatically: weight × today's rate". **T-168 (28-09-2026):** **Plan Jewellery Delivery** asks for Customer ID and **Item from your stock** (name, metal, weight, stock), with no amount or GST inputs. The button stays disabled until a piece is chosen, and an empty stock shows "No stock in this store — ask Super Admin to allocate inventory first". The piece's stock goes down; a wrong-metal piece is refused. The price follows `DOMAIN_LOGIC.md` §16.12's T-168 note. **T-171 (28-09-2026):** recording a sale no longer creates a bill. In Recent Sales, a sale without one shows **Generate bill**, which opens a dialog ("{item} × {qty}. The bill number is fixed once generated — later prints are duplicate copies") with the **Hallmarked (HUID)** checkbox. When ticked, it shows one row per piece: "Piece n", HUID number (upper-cased), and charge ₹, plus "Hallmark total ₹x — added to the bill before GST". Generating opens the bill marked **ORIGINAL**; afterwards the invoice number is a link and the bill shows **DUPLICATE COPY** in red. The bill page (store or company) shows the seller (store, or GoldWave for a company delivery), a "Hallmark (HUID)" list per piece, and a Hallmark charges line in the totals; the WhatsApp text includes the HUIDs and "(duplicate copy)". An EMI member's plan jewellery can be delivered (store or company) once their last EMI is paid.

Business logic for store profit distribution and Store Wallet: `DOMAIN_LOGIC.md` §16.

---

## Reports

| Report             | Key filters / columns                                        |
| ------------------ | ------------------------------------------------------------ |
| Membership         | Customer ID, plan, sponsor, placement, status, join date     |
| EMI                | Plan, installment no., due date, paid date, status, member   |
| Level Income       | Source payment, member, level, rate, amount, status          |
| Pair/Reward        | Milestone, left/right counts, consumed entries, reward, date |
| Draw               | Cycle, group, member count, winner, prize, upline benefit    |
| Booster            | Level, qualification, month, amount, paid status             |
| Payment In         | Mode, reference, amount, status, date                        |
| Payment Out        | Recipient, amount, mode, reference, status, date             |
| Wallet/Ledger      | Credit/debit, category, source, amount, balance              |
| Store Sales        | Store, sale, profit base, distribution, date                 |
| Store Distribution | Owner/L1/L2/L3, rate, amount, source sale                    |

CSV/Excel/PDF export for operational reports; exports respect role permissions and filters; large exports are queued rather than blocking the web request (`PERFORMANCE_GUIDE.md`).

---

## Page-Level Acceptance Checklist — Member Portal

| Page                  | Must be visible                                                                        | Must work                                                                                             |
| --------------------- | -------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Dashboard             | Plan, payment/EMI, income, team/direct counts, draw/booster                            | All summary values link to source modules                                                             |
| Profile               | Customer ID, profile, lock state                                                       | One-time edit then locked                                                                             |
| Complete Profile      | Pending fields                                                                         | One successful submission only; it also fills the person's other IDs that have not submitted (T-251)  |
| Change Request        | Old/new value, reason, status                                                          | Submit and track request                                                                              |
| Membership            | Plan + product benefit                                                                 | View current plan/entitlement                                                                         |
| EMI                   | All installments                                                                       | Pay and see confirmed status                                                                          |
| Payment History       | All payment records                                                                    | Filter/detail/reference                                                                               |
| Directs               | Personal directs only                                                                  | Navigate to direct/member detail                                                                      |
| Tree                  | Binary placement                                                                       | Expand/zoom/pan/search                                                                                |
| Level Income          | L1–L12 entries                                                                         | Show source payment and amount                                                                        |
| Pair                  | Left/right progress + milestones                                                       | Show unused/consumed concept                                                                          |
| Booster               | Direct/team qualification                                                              | Show 3-month schedule                                                                                 |
| Draw                  | Groups/search/winners                                                                  | Show own draw and group results                                                                       |
| Wallet                | Balance + ledger                                                                       | Every balance change traceable                                                                        |
| Payout                | Withdrawable balance, configurable minimum, verified bank details, TDS, payout methods | Submit eligible withdrawal request; track status/history; support bank transfer and Cheque processing |
| Reports               | Own reports                                                                            | Export/download                                                                                       |
| Notifications/Support | Requests/notices                                                                       | Status tracking                                                                                       |

## Page-Level Acceptance Checklist — Admin / Super Admin

| Area                | Acceptance points                                                                                                                       |
| ------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Members             | Search by GWL ID; profile; sponsor; placement; plan; status; financial history                                                          |
| Payments            | Online verification; cash approval; failed visibility                                                                                   |
| EMI                 | Schedule and actual payment status; overdue reporting                                                                                   |
| Products/Rates      | Configure item/rate references with effective dates                                                                                     |
| Compensation        | View/configure rules; calculation audit; no duplicate credits                                                                           |
| Pair                | Milestone progress; consumed entries; qualification                                                                                     |
| Draw                | Group generation; search; sequential winner execution; upline benefit                                                                   |
| Booster             | Qualification and scheduled 3-month benefits                                                                                            |
| Payout              | Payout request queue; configurable minimum; Cheque, GPay/UPI, Bank Transfer/in-app payout; bulk/batch payouts; references and audit     |
| Wallet              | Full ledger/reconciliation                                                                                                              |
| Profile Requests    | Approve/reject with old/new snapshots                                                                                                   |
| Dummy Entries       | Daily settings, generated queue, assignment and audit                                                                                   |
| Stores              | Multiple stores, owner, sales, profit and distributions                                                                                 |
| Reports             | Filter/export across all financial/business modules                                                                                     |
| System Jobs         | Run status, failures, retry visibility                                                                                                  |
| Store Wallet        | Store allocation/advance; Super Admin top-ups; Admin payment deductions; balance and immutable ledger                                   |
| Purchase/Repurchase | Member ID; item/weight/rate/amount; GST; invoice; Store Wallet payment; 2%/1%/0.5%/0.25% distribution; duplicate-beneficiary protection |
| Invoice             | Generate for confirmed purchase/repurchase; print and WhatsApp share                                                                    |
| Store Activity Log  | Super Admin can review complete store activity: store, operator, timestamp, action, affected record, old/new values                     |

## Writing Rule

Describe observable behavior and decisions, not a step-by-step implementation. Keep each rule in its canonical document and link across documents — business rules and calculations belong in `DOMAIN_LOGIC.md`; conceptual data relationships belong in `DATABASE_SCHEMA.md`; end-to-end flows belong in `FLOWCHART.md`.
