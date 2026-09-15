@extends('layouts.admin')

@section('title', 'Edit Pengguna — Admin Tripin')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-2 text-xs font-bold text-slate-400">
        <a href="{{ route('admin.users.index') }}" class="hover:text-emerald-600">Kelola Pengguna</a>
        <span>/</span>
        <span class="text-slate-800">Edit Pengguna: {{ $user->name }}</span>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-10 space-y-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Perbarui Data & Peran Pengguna</h1>
            <p class="text-xs text-slate-500 mt-1">Ubah nama, email, hak akses (role), atau atur ulang kata sandi pengguna</p>
        </div>

        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <!-- Name -->
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email *</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Role Selection -->
                <div>
                    <label for="role" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Peran / Hak Akses (Role) *</label>
                    <select id="role" name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="user" {{ old('role', $user->role) === 'user' ? 'selected' : '' }}>Wisatawan (User Biasa)</option>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrator (Akses Penuh Backoffice)</option>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Perhatian: Pengguna dengan peran Administrator memiliki kontrol penuh atas seluruh data aplikasi.</p>
                    @error('role') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Optional Reset Password -->
                <div class="pt-4 border-t border-slate-100">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reset Kata Sandi Baru (Opsional)</label>
                    <input type="password" id="password" name="password" placeholder="Biarkan kosong jika tidak ingin mengubah kata sandi"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    <p class="text-[11px] text-slate-400 mt-1">Minimal 6 karakter jika diisi.</p>
                    @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
