@extends('layouts.app')
@section('title', 'Hak akses')
@section('content')
    <div class="mb-6"><h1 class="text-3xl font-bold tracking-tight">Hak akses role</h1><p class="mt-1 text-slate-600">Role inti tetap Admin, Petugas, dan Anggota; hanya permission role Petugas dan Anggota yang dapat diatur.</p></div>
    <div class="grid gap-5 lg:grid-cols-3">
        @foreach ($roles as $role)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4"><h2 class="text-lg font-semibold">{{ $role->name }}</h2><p class="text-sm text-slate-500">{{ $role->slug }}</p></div>
                @if ($role->slug === 'admin')
                    <p class="mb-4 rounded-lg bg-indigo-50 p-3 text-sm text-indigo-800">Role sistem memiliki akses penuh dan tidak dapat dibatasi dari halaman ini.</p>
                    <ul class="space-y-2 text-sm">
                        @foreach ($permissions as $permission)
                            <li class="flex items-center gap-2"><span class="text-emerald-700">✓</span>{{ $permission->name }}</li>
                        @endforeach
                    </ul>
                @else
                    @php($allowedSlugs = $editableRolePermissions[$role->slug] ?? [])
                    <form method="POST" action="{{ route('access.roles.update', $role) }}" data-api-url="{{ route('v1.access.roles.update', $role) }}" data-api-method="PUT" data-api-success-url="{{ route('access.index') }}" data-api-success-message="Hak akses role berhasil diperbarui.">
                        @csrf @method('PUT')
                        <div class="space-y-3">
                            @foreach ($permissions->whereIn('slug', $allowedSlugs) as $permission)
                                <label class="flex items-start gap-3 text-sm">
                                    <input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id)) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span><span class="block font-medium">{{ $permission->name }}</span><span class="text-slate-500">{{ $permission->description }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        <button class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan hak akses</button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
@endsection
