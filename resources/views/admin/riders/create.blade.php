@extends('layouts.admin')

@section('title', 'Add Rider')

@section('content')
    <x-page-header
        title="Add Delivery Rider"
        subtitle="Create a rider account for the Android delivery app."
        :back-url="route('admin.riders.index')"
        back-label="All riders"
    />

    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('admin.riders.store') }}" class="space-y-4">
            @csrf

            <x-input name="name" label="Full Name" placeholder="e.g. Rahim Uddin" required />

            <x-input
                name="email"
                label="Email Address"
                type="email"
                placeholder="rahim@gasdelivery.test"
                hint="Used to sign into the mobile app (automatically opens the Delivery workspace)."
                required
            />

            <x-input
                name="phone"
                label="Mobile Number"
                type="tel"
                placeholder="01710000006"
                hint="Bangladeshi mobile format (01XXXXXXXXX). Shown to customers for delivery calls."
                required
            />

            <x-input
                name="password"
                label="Password"
                type="password"
                hint="Minimum 8 characters with uppercase, lowercase, and numbers."
                required
            />

            <x-input
                name="password_confirmation"
                label="Confirm Password"
                type="password"
                required
            />

            <label class="inline-flex items-center gap-2 text-sm text-[#0F2942] cursor-pointer pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]">
                <span>Active (rider can sign in immediately)</span>
            </label>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <x-button :href="route('admin.riders.index')" variant="outline">Cancel</x-button>
                <x-button type="submit" variant="primary">Create Rider</x-button>
            </div>
        </form>
    </x-card>
@endsection
