@extends('layouts.app')
@section('title', 'Petugas')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Akun petugas</h1><p class="mt-1 text-slate-600">Kelola akun dengan role Admin atau Petugas. Profil Anggota dikelola terpisah.</p></div>
        <a href="{{ route('users.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah akun petugas</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari nama atau email" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Cari</button></form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Status akun</th><th class="px-5 py-3"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $user)
                <tr><td class="px-5 py-4 font-medium">{{ $user->name }}</td><td class="px-5 py-4">{{ $user->email }}</td><td class="px-5 py-4">{{ $user->role->name }}</td><td class="px-5 py-4">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="px-5 py-4 text-right"><div class="flex justify-end gap-3"><a href="{{ route('users.edit', $user) }}" class="font-semibold text-indigo-700">Ubah</a>@if ($user->loans_count === 0 && $user->returns_count === 0)<form method="POST" action="{{ route('users.destroy', $user) }}" data-api-url="{{ route('v1.users.destroy', $user) }}" data-api-method="DELETE" data-api-success-url="{{ route('users.index') }}" onsubmit="return confirm('Hapus akun ini?')">@csrf @method('DELETE')<button class="font-semibold text-rose-700">Hapus</button></form>@endif</div></td></tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada akun petugas.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
