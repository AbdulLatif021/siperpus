@extends('layouts.app')
@section('title', 'Anggota')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Anggota</h1><p class="mt-1 text-slate-600">Profil anggota tersimpan bersama akun dengan role Anggota.</p></div>
        <a href="{{ route('members.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah anggota</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari nama, nomor anggota, atau email" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">Cari</button></form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Nomor</th><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Kontak</th><th class="px-5 py-3">Bergabung</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($members as $member)
                    <tr><td class="px-5 py-4 font-medium">{{ $member->member_no }}</td><td class="px-5 py-4"><a href="{{ route('members.show', $member) }}" class="font-semibold text-indigo-700">{{ $member->user->name }}</a><span class="mt-1 block text-slate-500">{{ $member->user->email }}</span></td><td class="px-5 py-4">{{ $member->phone ?: '—' }}</td><td class="px-5 py-4">{{ $member->joined_at->format('d M Y') }}</td><td class="px-5 py-4">{{ ucfirst($member->status) }}</td><td class="px-5 py-4 text-right"><a href="{{ route('members.edit', $member) }}" class="font-semibold text-indigo-700">Ubah</a></td></tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Anggota tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $members->links() }}</div>
@endsection
