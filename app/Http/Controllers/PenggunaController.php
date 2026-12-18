<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\Http\Requests\PenggunaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $roles = array_keys(config('akses'));
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in($roles)],
            'status' => ['nullable', 'in:aktif,nonaktif,arsip'],
        ]);
        $status = $filter['status'] ?? null;
        $accounts = User::with('roles')
            ->when($status === 'arsip', fn ($query) => $query->onlyTrashed())
            ->when(in_array($status, ['aktif', 'nonaktif']), fn ($query) => $query->where('active', $status === 'aktif'))
            ->when($filter['role'] ?? null, fn ($query, $role) => $query->role($role))
            ->when(isset($filter['q']), function ($query) use ($filter) {
                $term = '%'.$filter['q'].'%';
                $query->where(fn ($q) => $q->whereLike('nama_lengkap', $term)
                    ->orWhereLike('username', $term)->orWhereLike('email', $term));
            })
            ->orderBy('nama_lengkap')->orderBy('id_user')
            ->paginate(10)->appends($filter);

        $edit = $request->integer('edit');
        $account = $edit ? User::with('roles')->findOrFail($edit) : new User;

        return view('kelola.pengguna', compact('accounts', 'account', 'roles', 'filter', 'status'));
    }

    public function store(PenggunaRequest $request): RedirectResponse
    {
        return $this->save($request, new User);
    }

    public function update(PenggunaRequest $request, User $pengguna): RedirectResponse
    {
        return $this->save($request, $pengguna);
    }

    private function save(PenggunaRequest $request, User $account): RedirectResponse
    {
        $creating = ! $account->exists;
        $this->change($account, function (User $user) use ($request) {
            $baru = ! $user->exists;
            $roleLama = $baru ? null : ($user->getRoleNames()->join(', ') ?: 'Tanpa role');

            $role = $request->validated('role');
            $active = $request->boolean('active');
            $roleChanged = ! $user->exists || ! $user->hasExactRoles([$role]);
            if ($user->is($request->user()) && ($roleChanged || ! $active)) {
                throw ValidationException::withMessages(['role' => 'Role dan status akun sendiri tidak dapat diubah.']);
            }

            $user->fill($request->safe()->only(['nama_lengkap', 'email', 'username', 'jabatan']));
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->active = $active;
            if ($request->filled('password')) {
                $user->password = Hash::make($request->validated('password'));
            }
            if ($user->exists && ($roleChanged || $user->isDirty(['email', 'password']) || ! $active)) {
                $user->session_version++;
            }
            $user->save();
            if ($roleChanged) {
                $user->syncRoles([$role]);
            }

            Aktivitas::pengguna($user, $baru ? 'tambah' : 'ubah', $roleLama);
        });

        return to_route('pengguna.index')->with('status', $creating ? 'Akun ditambahkan.' : 'Perubahan disimpan.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        abort_if($pengguna->is($request->user()), 403, 'Akun sendiri tidak dapat diarsipkan.');

        $this->change($pengguna, function (User $user) {
            $user->active = false;
            $user->session_version++;
            $user->save();
            $user->delete();

            Aktivitas::pengguna($user, 'arsip');
        });

        return to_route('pengguna.index')->with('status', 'Akun dipindahkan ke arsip.');
    }

    public function restore(User $pengguna): RedirectResponse
    {
        abort_unless($pengguna->trashed(), 404);

        $this->change($pengguna, function (User $user) {
            $user->active = false;
            $user->restore();

            Aktivitas::pengguna($user, 'pulihkan');
        });

        return to_route('pengguna.index', ['status' => 'nonaktif'])->with('status', 'Akun dipulihkan dalam keadaan nonaktif.');
    }

    // Kunci pelaku dan target secara berurutan agar dua admin tidak saling mencabut akses bersamaan.
    private function change(User $account, callable $operation): void
    {
        DB::transaction(function () use ($account, $operation) {
            $actorId = auth()->id();
            $users = User::withTrashed()->whereKey(array_filter([$actorId, $account->getKey()]))
                ->orderBy('id_user')->lockForUpdate()->get()->keyBy('id_user');
            $actor = $users->get($actorId);
            abort_unless($actor?->active && ! $actor->trashed() && $actor->can('pengguna.manage')
                && $actor->session_version === session('ohs_session_version'), 403);

            $target = $account->exists ? $users->get($account->getKey()) : $account;
            abort_unless($target && $target->trashed() === $account->trashed(), 409);
            $operation($target);
        }, 3);
    }
}
