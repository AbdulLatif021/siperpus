<div class="mx-auto max-w-3xl">
    <a href="{{ $member ? route('members.show', $member) : route('members.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke anggota</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $member ? 'Ubah anggota' : 'Tambah anggota' }}</h1>
    <form method="POST" action="{{ $action }}"
        data-api-url="{{ $member ? route('v1.members.update', $member) : route('v1.members.store') }}"
        data-api-method="{{ $method }}"
        data-api-success-url="{{ route('members.index') }}"
        class="mt-6 grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        @csrf @if ($method !== 'POST') @method($method) @endif
        <label class="block"><span class="text-sm font-medium">Nama lengkap <span class="text-rose-600">*</span></span><input name="name" value="{{ old('name', $member?->user?->name) }}" required maxlength="150" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Email <span class="text-rose-600">*</span></span><input type="email" name="email" value="{{ old('email', $member?->user?->email) }}" required maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Nomor anggota <span class="text-rose-600">*</span></span><input name="member_no" value="{{ old('member_no', $member?->member_no) }}" required maxlength="30" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Nomor telepon</span><input name="phone" value="{{ old('phone', $member?->phone) }}" maxlength="30" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Tanggal bergabung <span class="text-rose-600">*</span></span><input type="date" name="joined_at" value="{{ old('joined_at', $member?->joined_at?->format('Y-m-d') ?? now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Status</span><select name="status" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">@foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $member?->status ?? 'active') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="block sm:col-span-2"><span class="text-sm font-medium">Alamat</span><textarea name="address" rows="3" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $member?->address) }}</textarea></label>
        <label class="block"><span class="text-sm font-medium">Kata sandi {{ $member ? '(isi hanya jika ingin mengganti)' : '' }}{{ $member ? '' : ' *' }}</span><input type="password" name="password" {{ $member ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><span class="mt-1 block text-xs text-slate-500">Minimal 8 karakter.</span></label>
        <label class="block"><span class="text-sm font-medium">Konfirmasi kata sandi {{ $member ? '' : '*' }}</span><input type="password" name="password_confirmation" {{ $member ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <div class="flex justify-end sm:col-span-2"><button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan anggota</button></div>
    </form>
</div>
