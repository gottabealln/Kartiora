<?php

namespace App\Http\Controllers;

use App\Models\AccountingUser;
use App\Models\Buyer;
use App\Models\Reseller;
use App\Models\ResellerStaff;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\ResellerHelperService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SuperAdminUsersController extends Controller
{
    public function index(Request $request)
    {
        $cat = (string) $request->query('cat', 'accounting');
        if (!in_array($cat, ['accounting', 'sellers', 'resellers', 'reseller_staff', 'buyers'], true)) {
            $cat = 'accounting';
        }
        $q = trim((string) $request->query('q', ''));

        $counts = [
            'accounting'     => AccountingUser::count(),
            'sellers'        => Vendor::count(),
            'resellers'      => Reseller::count(),
            'reseller_staff' => ResellerStaff::count(),
            'buyers'         => Buyer::count(),
        ];

        $users = match ($cat) {
            'accounting' => AccountingUser::query()
                ->when($q !== '', fn ($qb) => $qb->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'sellers' => Vendor::query()
                ->when($q !== '', fn ($qb) => $qb->where('name', 'like', "%{$q}%")->orWhere('owner_email', 'like', "%{$q}%")->orWhere('subdomain', 'like', "%{$q}%"))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'resellers' => Reseller::query()
                ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
                ->select('resellers.*', 't.name as tier_name')
                ->when($q !== '', fn ($qb) => $qb->where('resellers.name', 'like', "%{$q}%")->orWhere('resellers.email', 'like', "%{$q}%")->orWhere('resellers.reseller_code', 'like', "%{$q}%"))
                ->orderByDesc('resellers.id')->paginate(20)->withQueryString(),
            'reseller_staff' => ResellerStaff::query()
                ->when($q !== '', fn ($qb) => $qb->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'buyers' => Buyer::query()
                ->when($q !== '', fn ($qb) => $qb->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
        };

        $tiers = Tier::where('level', '>=', 1)->orderBy('level')->get();

        return view('superadmin.users', [
            'cat'    => $cat,
            'q'      => $q,
            'counts' => $counts,
            'users'  => $users,
            'tiers'  => $tiers,
            'flash'  => session('sa_flash'),
        ]);
    }

    public function store(Request $request)
    {
        $cat   = (string) $request->input('category', 'accounting');
        $name  = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $phone = trim((string) $request->input('phone', ''));
        $pass  = (string) $request->input('password', '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'Name, valid email, and password (6+ chars) are required.']);
        }

        if ($cat === 'accounting') {
            if (AccountingUser::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'An accounting user with this email already exists.']);
            }
            $role = in_array($request->input('role'), ['accountant', 'accounts_manager', 'auditor'], true) ? $request->input('role') : 'accountant';
            AccountingUser::create([
                'name'          => $name,
                'email'         => $email,
                'password_hash' => Hash::make($pass),
                'role'          => $role,
                'status'        => 'active',
            ]);
            return redirect('/superadmin/users?cat=accounting')->with('sa_flash', ['type' => 'success', 'msg' => "Accounting user {$name} ({$role}) added."]);
        }

        if ($cat === 'sellers') {
            if (Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->exists()) {
                return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'A seller with this email already exists.']);
            }
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
            $slug = ($slug !== '' ? substr($slug, 0, 18) : 'store') . random_int(10, 99);
            Vendor::create([
                'subdomain'     => $slug,
                'name'          => $name,
                'business_type' => 'Online Store',
                'logo_initials' => strtoupper(substr($slug, 0, 2)),
                'owner_email'   => $email,
                'contact_email' => $email,
                'phone'         => $phone,
                'password_hash' => Hash::make($pass),
                'plan_tier'     => 'starter',
                'billing_cycle' => 'monthly',
                'plan_price'    => 999,
            ]);
            return redirect('/superadmin/users?cat=sellers')->with('sa_flash', ['type' => 'success', 'msg' => "Seller {$name} ({$slug}) added."]);
        }

        if ($cat === 'resellers') {
            if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'A reseller with this email already exists.']);
            }
            $tierId    = $request->filled('tier_id') ? (int) $request->input('tier_id') : null;
            $tierLevel = $tierId ? (int) (\App\Models\Tier::where('id', $tierId)->value('level') ?? 2) : 2;
            $code      = ResellerHelperService::generateUniqueResellerCode($tierLevel);
            Reseller::create([
                'reseller_code' => $code,
                'name'          => $name,
                'business_name' => trim((string) $request->input('business_name', '')) ?: $name,
                'email'         => $email,
                'phone'         => $phone,
                'password_hash' => Hash::make($pass),
                'tier_id'       => $tierId,
                'status'        => 'active',
            ]);
            return redirect('/superadmin/users?cat=resellers')->with('sa_flash', ['type' => 'success', 'msg' => "Reseller {$name} ({$code}) added."]);
        }

        if ($cat === 'buyers') {
            if (Buyer::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'A buyer with this email already exists.']);
            }
            Buyer::create([
                'name'          => $name,
                'email'         => $email,
                'phone'         => $phone,
                'password_hash' => Hash::make($pass),
            ]);
            return redirect('/superadmin/users?cat=buyers')->with('sa_flash', ['type' => 'success', 'msg' => "Buyer {$name} added."]);
        }

        return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'Invalid user category.']);
    }

    public function changePassword(Request $request, string $category, int $id)
    {
        $newPass = (string) $request->input('new_password', '');
        if (strlen($newPass) < 6) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'New password must be at least 6 characters.']);
        }

        $model = $this->findByCategory($category, $id);
        if (!$model) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'User not found.']);
        }

        $model->password_hash = Hash::make($newPass);
        $model->save();

        return back()->with('sa_flash', ['type' => 'success', 'msg' => 'Password updated successfully for ' . ($model->name ?? 'user') . '.']);
    }

    public function destroy(Request $request, string $category, int $id)
    {
        $model = $this->findByCategory($category, $id);
        if (!$model) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'User not found.']);
        }
        $label = $model->name ?? ('#' . $id);
        $model->delete();

        return back()->with('sa_flash', ['type' => 'success', 'msg' => "Removed {$label} from " . str_replace('_', ' ', $category) . "."]);
    }

    private function findByCategory(string $category, int $id)
    {
        return match ($category) {
            'accounting'     => AccountingUser::find($id),
            'sellers'        => Vendor::find($id),
            'resellers'      => Reseller::find($id),
            'reseller_staff' => ResellerStaff::find($id),
            'buyers'         => Buyer::find($id),
            default          => null,
        };
    }
}
