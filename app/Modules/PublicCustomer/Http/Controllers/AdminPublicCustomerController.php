<?php

namespace App\Modules\PublicCustomer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminPublicCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $stats = [
            'total_customers' => 0,
            'otp_verified' => 0,
            'pure_customers' => 0,
            'wallet_sum' => 0,
        ];

        $rows = collect();

        if (Schema::hasTable('core_public_accounts') && Schema::hasTable('users')) {
            $stats['total_customers'] = (int) DB::table('core_public_accounts')
                ->where('actor_type', 'customer')
                ->count();

            $stats['otp_verified'] = (int) DB::table('core_public_accounts')
                ->where('actor_type', 'customer')
                ->where('otp_verified', 1)
                ->count();

            if (Schema::hasTable('core_memberships')) {
                $stats['pure_customers'] = (int) DB::table('core_public_accounts as a')
                    ->join('users as u', 'u.id', '=', 'a.user_id')
                    ->where('a.actor_type', 'customer')
                    ->whereNull('u.platform_role_id')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))
                            ->from('core_memberships as m')
                            ->whereColumn('m.user_id', 'u.id');
                    })
                    ->count();
            }

            if (Schema::hasTable('core_wallets')) {
                $stats['wallet_sum'] = (int) DB::table('core_wallets as w')
                    ->join('core_public_accounts as a', 'a.id', '=', 'w.public_account_id')
                    ->where('a.actor_type', 'customer')
                    ->sum('w.available_minor');
            }

            $query = DB::table('core_public_accounts as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->leftJoin('core_wallets as w', 'w.public_account_id', '=', 'a.id')
                ->select([
                    'a.id as account_id',
                    'a.user_id',
                    'a.full_name',
                    'a.mobile',
                    'a.actor_type',
                    'a.referral_code',
                    'a.referred_by_code',
                    'a.otp_verified',
                    'a.created_at',
                    'u.email',
                    'u.status as user_status',
                    'u.platform_role_id',
                    'u.province',
                    'u.city',
                    'u.last_login_at',
                    DB::raw('COALESCE(w.available_minor, 0) as available_minor'),
                    DB::raw('COALESCE(w.pending_minor, 0) as pending_minor'),
                ])
                ->where('a.actor_type', 'customer');

            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('a.full_name', 'like', $like)
                        ->orWhere('a.mobile', 'like', $like)
                        ->orWhere('a.referral_code', 'like', $like)
                        ->orWhere('u.email', 'like', $like);
                });
            }

            if (in_array($statusFilter, ['active', 'suspended'], true)) {
                $query->where('u.status', $statusFilter);
            }

            $rows = $query->orderByDesc('a.id')->paginate(25)->withQueryString();

            $userIds = collect($rows->items())->pluck('user_id')->filter()->unique()->values()->all();
            $membershipCounts = [];
            if (!empty($userIds) && Schema::hasTable('core_memberships')) {
                $membershipCounts = DB::table('core_memberships')
                    ->whereIn('user_id', $userIds)
                    ->where('status', 'active')
                    ->select('user_id', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('user_id')
                    ->pluck('cnt', 'user_id')
                    ->all();
            }

            foreach ($rows as $r) {
                $r->workspace_count = (int) ($membershipCounts[$r->user_id] ?? 0);
            }
        }

        return view('public-customer::admin.index', [
            'stats' => $stats,
            'rows' => $rows,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function toggleStatus(Request $request, int $userId): RedirectResponse
    {
        $actorId = (int) $request->user()->getAuthIdentifier();
        if ($userId === $actorId) {
            return back()->withErrors(['customer' => 'امکان تغییر وضعیت حساب خودتان وجود ندارد.']);
        }

        if (!Schema::hasTable('users')) {
            return back()->withErrors(['customer' => 'جدول کاربران در دسترس نیست.']);
        }

        $target = DB::table('users')->where('id', $userId)->first();
        if (!$target) {
            return back()->withErrors(['customer' => 'کاربر موردنظر یافت نشد.']);
        }

        if (!empty($target->platform_role_id)) {
            return back()->withErrors(['customer' => 'این کاربر عضو تیم مدیریت پلتفرم است و از این بخش مسدود نمی‌شود.']);
        }

        $newStatus = strtolower((string) ($target->status ?? 'active')) === 'active' ? 'suspended' : 'active';
        DB::table('users')->where('id', $userId)->update([
            'status' => $newStatus,
            'updated_at' => now(),
        ]);

        $msg = $newStatus === 'active'
            ? "حساب مشتری «{$target->name}» فعال شد."
            : "حساب مشتری «{$target->name}» تعلیق شد.";

        return back()->with('status', $msg);
    }
}
