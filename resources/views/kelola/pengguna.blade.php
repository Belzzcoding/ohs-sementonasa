@extends('layout.app')
@section('title', 'Manajemen Pengguna')

@section('page')
@php
    $query = $filter + ['page' => $accounts->currentPage()];
    $archived = $status === 'arsip';
@endphp
<div id="user-list" class="space-y-5">
    <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Pengaturan' => null, 'Manajemen Pengguna' => null]" />

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="hidden size-11 place-items-center rounded-xl bg-blue-50 text-blue-600 sm:grid">
                    <i data-lucide="user-cog" class="size-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-semibold">{{ $archived ? 'Arsip akun' : 'Akun Unit OHS' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Kelola akun, jabatan, dan akses ke aplikasi.</p>
                </div>
            </div>
            <a class="ohs-btn ohs-primary" href="{{ route('pengguna.index', ['baru' => 1]) }}">
                <i data-lucide="plus" class="size-4"></i>Tambah pengguna
            </a>
        </header>

        <form method="GET" action="{{ route('pengguna.index') }}"
            class="grid items-end gap-3 border-t border-slate-200 bg-slate-50/60 p-5 text-sm md:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_auto]">
            <label class="md:col-span-2 xl:col-span-1">Cari pengguna
                <input name="q" type="search" placeholder="Nama, username, atau email" maxlength="100" value="{{ $filter['q'] ?? '' }}">
            </label>
            <label>Role
                <select name="role">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role)
                        <option @selected(($filter['role'] ?? '') === $role)>{{ $role }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="">Semua nonarsip</option>
                    @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'arsip' => 'Arsip'] as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2">
                <button type="submit" class="ohs-btn">Terapkan</button>
                <a class="ohs-btn" href="{{ route('pengguna.index') }}">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm" aria-label="Pengguna Unit OHS">
                <thead class="border-y border-slate-200 bg-slate-100 text-[13px] text-slate-600">
                    <tr>
                        @foreach (['Pengguna', 'Jabatan', 'Role', 'Status', 'Login terakhir (WITA)', 'Aksi'] as $title)
                            <th scope="col">{{ $title }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($accounts as $user)
                        @php
                            $self = $user->is(auth()->user());
                            $role = $user->getRoleNames()->first();
                            $action = $archived ? 'Pulihkan' : 'Arsipkan';
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-blue-50 font-semibold text-blue-700">
                                        {{ Str::upper(Str::substr($user->nama_lengkap, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0 wrap-anywhere">
                                        <strong class="font-semibold">{{ $user->nama_lengkap }}</strong>
                                        @if ($self)<span class="text-xs text-blue-700">(Anda)</span>@endif
                                        <div class="mt-0.5 text-xs text-slate-500">{{ $user->username }} · {{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Jabatan">{{ $user->jabatan ?: '–' }}</td>
                            <td data-label="Role"><span class="inline-block rounded-md bg-slate-100 px-2 py-1 text-xs font-medium">{{ $role }}</span></td>
                            <td data-label="Status">
                                <span @class(['inline-flex items-center gap-1.5 text-xs font-medium', 'text-emerald-700' => $user->active, 'text-slate-500' => ! $user->active])>
                                    <span class="size-2 rounded-full bg-current"></span>
                                    {{ $archived ? 'Arsip' : ($user->active ? 'Aktif' : 'Nonaktif') }}
                                </span>
                            </td>
                            <td data-label="Login terakhir (WITA)" class="text-[13px] text-slate-600">
                                {{ $user->last_login_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y, H.i') ?? 'Belum pernah' }}
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    @unless ($archived)
                                        <a class="font-medium text-blue-700 hover:underline" href="{{ route('pengguna.index', $query + ['edit' => $user->getKey()]) }}">Edit</a>
                                    @endunless
                                    @unless ($self)
                                        <form method="POST" data-confirm="{{ $action }}" data-name="{{ $user->nama_lengkap }}"
                                            action="{{ route($archived ? 'pengguna.restore' : 'pengguna.destroy', $user) }}">
                                            @csrf
                                            @method($archived ? 'PATCH' : 'DELETE')
                                            <button class="font-medium text-slate-600 hover:underline" type="submit">{{ $action }}</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($accounts->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada akun yang cocok.</p>
        @endif
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-5 text-sm text-slate-600">
            <span>{{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} dari {{ $accounts->total() }} akun</span>
            <div class="flex gap-2">
                @if ($accounts->previousPageUrl())<a class="ohs-btn" href="{{ $accounts->previousPageUrl() }}">Sebelumnya</a>@endif
                @if ($accounts->nextPageUrl())<a class="ohs-btn" href="{{ $accounts->nextPageUrl() }}">Berikutnya</a>@endif
            </div>
        </footer>
    </section>
</div>
@endsection

@push('dialogs')
<x-confirm-modal id="user-confirm" :title="$archived ? 'Pulihkan akun?' : 'Arsipkan akun?'" :confirm="$archived ? 'Pulihkan' : 'Arsipkan'">
    <strong id="target-name"></strong> {{ $archived ? 'akan dipulihkan dalam keadaan nonaktif.' : 'tidak akan dapat login. Akun dapat dipulihkan melalui filter Arsip.' }}
</x-confirm-modal>

@if ($account->exists || request()->boolean('baru'))
    @php
        $own = $account->is(auth()->user());
        $currentRole = $account->getRoleNames()->first() ?? 'Viewer';
        $selectedRole = $own ? $currentRole : old('role', $currentRole);
        $active = $own ? 1 : (int) old('active', $account->active ?? true);
    @endphp
    <x-drawer id="user-panel" :title="$account->exists ? 'Edit pengguna' : 'Tambah pengguna'" :data-back="route('pengguna.index', $query)">
        <form id="user-form" method="POST" class="grid gap-4"
            action="{{ $account->exists ? route('pengguna.update', $account) : route('pengguna.store') }}">
            @csrf
            @if ($account->exists) @method('PATCH') @endif
            @if ($errors->any())
                <ul role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <label>Nama lengkap<input name="nama_lengkap" required maxlength="255" value="{{ old('nama_lengkap', $account->nama_lengkap) }}"></label>
            <label>Username<input name="username" required maxlength="100" value="{{ old('username', $account->username) }}"></label>
            <label>Email<input name="email" type="email" @readonly($own) required maxlength="255" value="{{ $own ? $account->email : old('email', $account->email) }}"></label>
            <label>Jabatan (opsional)<input name="jabatan" maxlength="100" value="{{ old('jabatan', $account->jabatan) }}"></label>
            <div class="grid grid-cols-2 gap-3">
                <label>Role
                    <select name="role" @disabled($own)>
                        @foreach ($roles as $role)<option @selected($selectedRole === $role)>{{ $role }}</option>@endforeach
                    </select>
                </label>
                <label>Status
                    <select name="active" @disabled($own)>
                        <option value="1" @selected($active)>Aktif</option>
                        <option value="0" @selected(! $active)>Nonaktif</option>
                    </select>
                </label>
            </div>
            @if ($own)
                <input type="hidden" name="role" value="{{ $currentRole }}">
                <input type="hidden" name="active" value="1">
            @endif
            <p class="text-xs leading-5 text-slate-600">
                {{ $own ? 'Role dan status akun sendiri hanya dapat diubah oleh Super Admin lain.' : 'Hak akses mengikuti role yang dipilih. Jabatan hanya untuk informasi profil.' }}
            </p>
            @if ($own)
                <a href="{{ route('akun.profil') }}" class="ohs-btn">Ubah email di Edit profil</a>
                <a href="{{ route('akun.keamanan') }}" class="ohs-btn">Ganti password di Keamanan akun</a>
            @else
                <div class="grid gap-3 border-t border-slate-200 pt-4">
                    <label>{{ $account->exists ? 'Password baru (opsional)' : 'Password' }}
                        <input name="password" type="password" minlength="{{ \App\AturanPassword::MIN }}" maxlength="72"
                            autocomplete="new-password" @required(! $account->exists)>
                    </label>
                    <label>Konfirmasi password
                        <input name="password_confirmation" type="password" autocomplete="new-password" maxlength="72" @required(! $account->exists)>
                    </label>
                    <p class="text-xs text-slate-600">
                        Minimal {{ \App\AturanPassword::MIN }} karakter, maksimal {{ \App\AturanPassword::MAX_BYTE }} byte.
                    </p>
                    @if ($account->exists)
                        <label>Password Super Admin saat ini
                            <input name="current_password" type="password" autocomplete="current-password" maxlength="256">
                        </label>
                        <p class="text-xs leading-5 text-slate-600">
                            Isi ketiga kolom hanya untuk mereset password. Semua sesi akun tersebut akan dicabut.
                        </p>
                    @endif
                </div>
            @endif
        </form>
        <x-slot:footer>
            <button class="ohs-btn" type="button" data-dismiss>Batal</button>
            <button class="ohs-btn ohs-primary" type="submit" form="user-form">{{ $account->exists ? 'Simpan perubahan' : 'Simpan akun' }}</button>
        </x-slot:footer>
    </x-drawer>
@endif
@endpush
