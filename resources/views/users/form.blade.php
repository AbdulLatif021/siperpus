<div class="mx-auto max-w-2xl">
    <a href="{{ route('users.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke akun petugas</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $user ? 'Ubah akun petugas' : 'Tambah akun petugas' }}</h1>
    <form method="POST" action="{{ $action }}"
        data-api-url="{{ $user ? route('v1.users.update', $user) : route('v1.users.store') }}"
        data-api-method="{{ $method }}"
        data-api-success-url="{{ route('users.index') }}"
        class="mt-6 grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        @csrf @if ($method !== 'POST') @method($method) @endif
        <label class="block sm:col-span-2"><span class="text-sm font-medium">Nama <span class="text-rose-600">*</span></span><input name="name" value="{{ old('name', $user?->name) }}" required maxlength="150" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block sm:col-span-2"><span class="text-sm font-medium">Email <span class="text-rose-600">*</span></span><input type="email" name="email" value="{{ old('email', $user?->email) }}" required maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Role <span class="text-rose-600">*</span></span><select name="role_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">@foreach ($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id', $user?->role_id) == $role->id)>{{ $role->name }}</option>@endforeach</select></label>
        <label class="block"><span class="text-sm font-medium">Status akun</span><select name="is_active" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="1" @selected((string) old('is_active', $user?->is_active ?? true) === '1')>Aktif</option><option value="0" @selected((string) old('is_active', $user?->is_active ?? true) === '0')>Nonaktif</option></select></label>
        <label class="block"><span class="text-sm font-medium">Kata sandi {{ $user ? '(opsional)' : '*' }}</span><input type="password" name="password" {{ $user ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Konfirmasi kata sandi {{ $user ? '(opsional)' : '*' }}</span><input type="password" name="password_confirmation" {{ $user ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <div class="flex justify-end sm:col-span-2"><button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan akun</button></div>
    </form>
</div>
