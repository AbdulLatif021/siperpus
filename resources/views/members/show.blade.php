@extends('layouts.app')
@section('title', $member->user->name)
@section('content')
    <div data-api-resource-url="{{ route('v1.members.show', $member) }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div><a href="{{ route('members.index') }}" class="text-sm font-semibold text-indigo-700">← Daftar anggota</a><h1 class="mt-3 text-3xl font-bold" data-api-bind="user.name">{{ $member->user->name }}</h1><p class="mt-1 text-slate-600"><span data-api-bind="member_no">{{ $member->member_no }}</span> · <span data-api-bind="user.email">{{ $member->user->email }}</span></p></div>
        <div class="flex gap-2"><a href="{{ route('members.edit', $member) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Ubah</a>@if ($member->loans->isEmpty())<form method="POST" action="{{ route('members.destroy', $member) }}" data-api-url="{{ route('v1.members.destroy', $member) }}" data-api-method="DELETE" data-api-success-url="{{ route('members.index') }}" onsubmit="return confirm('Hapus data anggota ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700">Hapus</button></form>@endif</div>
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-semibold">Profil</h2><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-slate-500">Telepon</dt><dd data-api-bind="phone">{{ $member->phone ?: '—' }}</dd></div><div><dt class="text-slate-500">Alamat</dt><dd class="whitespace-pre-line" data-api-bind="address">{{ $member->address ?: '—' }}</dd></div><div><dt class="text-slate-500">Bergabung</dt><dd data-api-bind="joined_at" data-api-format="date">{{ $member->joined_at->format('d M Y') }}</dd></div><div><dt class="text-slate-500">Status</dt><dd data-api-bind="status" data-api-format="member-status">{{ ucfirst($member->status) }}</dd></div></dl></section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2"><h2 class="font-semibold">Riwayat peminjaman</h2><div class="mt-3 divide-y divide-slate-100">
            @forelse ($member->loans as $loan)
                <a href="{{ route('loans.show', $loan) }}" class="flex flex-wrap justify-between gap-2 py-3"><span>Peminjaman #{{ $loan->id }} · {{ $loan->loan_date->format('d M Y') }}</span><span class="text-sm text-slate-500">{{ $loan->status === 'active' ? 'Aktif' : 'Selesai' }}</span></a>
            @empty
                <p class="py-4 text-sm text-slate-500">Belum ada riwayat peminjaman.</p>
            @endforelse
        </div></section>
    </div>
    </div>
@endsection
