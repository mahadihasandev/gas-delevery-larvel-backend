@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
    <x-card class="shadow-md border-slate-200">
        <div class="mb-5">
            <h1 class="text-lg font-bold text-[#0F2942]">ড্যাশবোর্ড লগইন (Dashboard Sign In)</h1>
            <p class="text-xs text-slate-500 mt-0.5">অর্ডার, ডেলিভারি, রাইডার ও পেমেন্ট পরিচালনার জন্য অ্যাডমিন বা ম্যানেজার হিসেবে লগইন করুন।</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
            @csrf

            <x-input
                name="email"
                label="১. ইমেইল (Email address)"
                type="email"
                placeholder="admin@gasdelivery.test"
                autocomplete="email"
                autofocus
                required
            />

            <x-input
                name="password"
                label="২. পাসওয়ার্ড (Password)"
                type="password"
                placeholder="••••••••"
                autocomplete="current-password"
                required
            />

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]"
                    />
                    <span>আমাকে লগইন রাখুন (Keep me signed in)</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full mt-2">
                ড্যাশবোর্ডে প্রবেশ করুন (Sign in)
            </x-button>
        </form>
    </x-card>
@endsection
