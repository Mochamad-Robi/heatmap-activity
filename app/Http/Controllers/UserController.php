<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\Dealer;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Menu Master Role: kelola akun pengguna (khusus Super Admin). */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:' . implode(',', array_column(Role::cases(), 'value'))],
        ]);

        $users = User::query()
            ->with('dealer.kabupaten')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('dealer', fn ($d) => $d->where('name', 'like', "%{$q}%"));
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = User::query()->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        $dealers = Dealer::query()->with('kabupaten')->orderBy('name')->get()
            ->groupBy(fn (Dealer $d) => $d->kabupaten->display_name)
            ->sortKeys();

        return view('master-role.index', compact('users', 'counts', 'dealers', 'filters'));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User();
        $this->fill($user, $data);
        $user->save();

        ActivityLogger::log('create', "Menambah pengguna {$user->name} (@{$user->username}) sebagai {$user->role->label()}.", $user);

        return redirect()->route('master-role.index')->with('status', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $this->guardSelf($request->user(), $user, Role::from($data['role']), (bool) $data['is_active']);

        $this->fill($user, $data);
        $changed = array_keys($user->getDirty());
        $user->save();

        ActivityLogger::log(
            'update',
            "Mengubah pengguna {$user->name} (@{$user->username}).",
            $user,
            ['kolom' => array_values(array_diff($changed, ['password', 'remember_token']))]
                + (in_array('password', $changed, true) ? ['password' => 'diganti'] : []),
        );

        return redirect()->route('master-role.index')->with('status', "Data {$user->name} berhasil disimpan.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canAccessMenu('master-role'), 403);

        $newStatus = ! $user->is_active;
        $this->guardSelf($request->user(), $user, $user->role, $newStatus);

        $user->forceFill(['is_active' => $newStatus])->save();

        ActivityLogger::log('update', ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$user->name} (@{$user->username}).", $user);

        return back()->with('status', "Akun {$user->name} sekarang " . ($newStatus ? 'aktif.' : 'nonaktif.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canAccessMenu('master-role'), 403);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }
        if ($user->role === Role::SuperAdmin && $this->activeSuperAdminsExcept($user) === 0) {
            throw ValidationException::withMessages(['user' => 'Minimal harus ada 1 Super Admin aktif.']);
        }

        $label = "{$user->name} (@{$user->username})";
        $user->delete();

        ActivityLogger::log('delete', "Menghapus pengguna {$label}.");

        return back()->with('status', "Pengguna {$label} dihapus.");
    }

    private function fill(User $user, array $data): void
    {
        $role = Role::from($data['role']);

        $user->forceFill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'role' => $role,
            'dealer_id' => $role === Role::Dealer ? $data['dealer_id'] : null,
            'is_active' => (bool) $data['is_active'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password']; // di-hash otomatis oleh cast "hashed"
        }
    }

    /** Cegah Super Admin mengunci dirinya sendiri / menghabiskan Super Admin aktif. */
    private function guardSelf(User $actor, User $target, Role $newRole, bool $newActive): void
    {
        if ($target->is($actor) && ($newRole !== Role::SuperAdmin || ! $newActive)) {
            throw ValidationException::withMessages(['user' => 'Anda tidak bisa menonaktifkan atau menurunkan role akun Anda sendiri.']);
        }

        $losesSuperAdmin = $target->role === Role::SuperAdmin && $target->is_active
            && ($newRole !== Role::SuperAdmin || ! $newActive);

        if ($losesSuperAdmin && $this->activeSuperAdminsExcept($target) === 0) {
            throw ValidationException::withMessages(['user' => 'Minimal harus ada 1 Super Admin aktif.']);
        }
    }

    private function activeSuperAdminsExcept(User $user): int
    {
        return User::query()
            ->where('role', Role::SuperAdmin->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->count();
    }
}