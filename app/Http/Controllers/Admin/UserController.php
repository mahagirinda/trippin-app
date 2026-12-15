<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::withCount(['itineraries', 'reviews', 'favorites']);

        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($request->filled('role') && in_array($request->role, ['admin', 'user'], true)) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total' => User::count(),
            'admins' => User::where('role', 'admin')->count(),
            'tourists' => User::where('role', 'user')->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => Str::lower(trim($request->input('email'))),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:admin,user'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (Auth::id() === $user->id && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat mencabut peran admin dari akun Anda sendiri.');
        }

        $original = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];

        $user->name = $validated['name'];
        $user->email = Str::lower($validated['email']);
        $user->role = $validated['role'];

        $passwordChanged = ! empty($validated['password']);
        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
            $user->remember_token = Str::random(60);
        }

        $changedFields = array_keys($user->getDirty());
        $user->save();

        if ($passwordChanged && Auth::id() !== $user->id && config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        AuditLog::record(
            event: 'admin_user_updated',
            description: "Admin memperbarui data pengguna {$user->name} ({$user->email}).",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $user,
            metadata: [
                'target_user_id' => $user->id,
                'target_email' => $user->email,
                'before' => $original,
                'after' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'changed_fields' => array_values(array_diff($changedFields, ['password', 'remember_token'])),
                'password_changed' => $passwordChanged,
            ],
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui!");
    }

    public function unlock(Request $request, User $user): RedirectResponse
    {
        $user->unlockAccount();

        $normalizedEmail = Str::lower($user->email);
        $recentIps = AuditLog::query()
            ->where('user_id', $user->id)
            ->whereIn('event', ['login_failed', 'account_locked', 'login_blocked'])
            ->whereNotNull('ip_address')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->distinct()
            ->pluck('ip_address');

        foreach ($recentIps as $ip) {
            RateLimiter::clear(Str::transliterate($normalizedEmail.'|'.$ip));
        }

        AuditLog::record(
            event: 'admin_user_unlocked',
            description: "Admin membuka penangguhan sementara akun {$user->name} ({$user->email}).",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $user,
            metadata: [
                'target_user_id' => $user->id,
                'target_email' => $user->email,
            ],
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Penangguhan akun {$user->name} berhasil dibuka.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $deletedSnapshot = [
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'target_email' => $user->email,
            'target_role' => $user->role,
        ];
        $name = $user->name;
        $avatar = $user->avatar;
        $userId = $user->id;
        $user->delete();

        if ($avatar && Storage::disk('public')->exists($avatar)) {
            Storage::disk('public')->delete($avatar);
        }

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->delete();
        }

        AuditLog::record(
            event: 'admin_user_deleted',
            description: "Admin menghapus pengguna {$name} ({$deletedSnapshot['target_email']}).",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: $deletedSnapshot,
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$name} berhasil dihapus dari sistem.");
    }
}
