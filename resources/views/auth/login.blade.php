@extends('layouts.app')

@section('title', 'Masuk ke Tripin — Travel Planner')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 sm:p-10 rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 text-2xl font-bold mb-2">
                🔑
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Selamat Datang Kembali</h2>
            <p class="text-xs text-slate-500">Masuk untuk melanjutkan perencanaan liburan Anda</p>
        </div>

        <form class="mt-8 space-y-5" action="{{ route('login') }}" method="POST">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                    placeholder="nama@email.com">
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                    placeholder="••••••••">
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember" name="remember" type="checkbox"
                        class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-slate-300 rounded-sm">
                    <label for="remember" class="ml-2 block text-xs font-medium text-slate-600">Ingat Saya</label>
                </div>
            </div>

            <div>
                <button type="submit"
                    class="w-full py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                    Masuk ke Akun
                </button>
            </div>
        </form>

        <!-- Quick Demo Accounts Helper -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider text-center mb-3">Akun Uji Coba Cepat</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="fillCredentials('admin@tripin.test', 'password')"
                    class="p-2.5 rounded-xl border border-indigo-100 bg-indigo-50/60 hover:bg-indigo-100 text-left transition">
                    <p class="text-xs font-bold text-indigo-900">Akun Admin</p>
                    <p class="text-[10px] text-indigo-600">admin@tripin.test</p>
                </button>
                <button type="button" onclick="fillCredentials('user@tripin.test', 'password')"
                    class="p-2.5 rounded-xl border border-emerald-100 bg-emerald-50/60 hover:bg-emerald-100 text-left transition">
                    <p class="text-xs font-bold text-emerald-900">Akun Wisatawan</p>
                    <p class="text-[10px] text-emerald-600">user@tripin.test</p>
                </button>
            </div>
        </div>

        <div class="text-center pt-2">
            <p class="text-xs text-slate-600">
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="font-bold text-emerald-600 hover:text-emerald-700">Daftar sekarang</a>
            </p>
        </div>
    </div>
</div>

<script>
function fillCredentials(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>
@endsection
