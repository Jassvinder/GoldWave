<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\Admin\CreateAdminUser;
use App\Actions\Admin\FindMemberEligibleForAdminPromotion;
use App\Actions\Admin\UpdateAdminUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\CreateAdminUserRequest;
use App\Http\Requests\SuperAdmin\FindMemberForAdminRequest;
use App\Http\Requests\SuperAdmin\UpdateAdminUserRequest;
use App\Models\User;
use App\Support\Dates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** INSTRUCTIONS.md S02 — create/manage Admin users; "access boundaries" = which store (if any) they own. */
class AdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        $admins = User::where('role', 'store_admin')
            ->with(['store', 'member'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'customer_id' => $user->member?->customer_id,
                'created_at' => Dates::date($user->created_at),
                'store' => $user->store ? [
                    'id' => $user->store->id,
                    'name' => $user->store->name,
                    'status' => $user->store->status,
                ] : null,
            ]);

        $companyAdmins = User::where('role', 'admin')
            ->orderByDesc('id')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'created_at' => Dates::date($user->created_at),
            ]);

        return Inertia::render('super-admin/admin-users', [
            'admins' => $admins,
            'company_admins' => $companyAdmins,
            'can_create_company_admins' => $request->user()->role === 'super_admin',
        ]);
    }

    /** 29-09-2026 (DOMAIN_LOGIC.md §2) — Super Admin creates a company Admin, who logs in with email + password. */
    public function storeCompanyAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['nullable', 'digits:10'], // T-255 — mobiles may repeat (members share them).
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'] ?: null,
            'password' => $data['password'],
            'role' => 'admin',
        ]);

        return redirect()->route('super-admin.admin-users.index')->with('status', 'Company Admin added.');
    }

    public function findMember(FindMemberForAdminRequest $request, FindMemberEligibleForAdminPromotion $action): JsonResponse
    {
        try {
            $member = $action($request->string('customer_id')->toString());
        } catch (ValidationException $e) {
            return response()->json(['valid' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'valid' => true,
            'member_name' => $member->user?->name,
            'member_customer_id' => $member->customer_id,
        ]);
    }

    public function store(CreateAdminUserRequest $request, FindMemberEligibleForAdminPromotion $find, CreateAdminUser $action): RedirectResponse
    {
        $member = $find($request->string('customer_id')->toString());

        $action($member);

        return redirect()->route('super-admin.admin-users.index')->with('status', 'Member promoted to Admin.');
    }

    public function update(UpdateAdminUserRequest $request, User $admin_user, UpdateAdminUser $action): RedirectResponse
    {
        $action(
            $admin_user,
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('mobile')->toString() ?: null,
        );

        return redirect()->route('super-admin.admin-users.index')->with('status', 'Admin user updated.');
    }
}
