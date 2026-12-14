@extends('layouts.admin')

@section('title', 'Edit Rider — '.$rider->name)

@section('content')
    <x-page-header
        :title="'Edit Rider: ' . $rider->name"
        subtitle="Update rider profile, mobile number, or active status."
        :back-url="route('admin.riders.show', $rider)"
        back-label="Rider profile"
    />

    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('admin.riders.update', $rider) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-input name="name" label="Full Name" :value="$rider->name" required />

            <x-input
                name="email"
                label="Email Address"
                type="email"
                :value="$rider->email"
                hint="Used by the delivery man to sign into the app."
                required
            />

            <x-input
                name="phone"
                label="Mobile Number"
                type="tel"
                :value="$rider->phone"
                hint="Bangladeshi mobile format (01XXXXXXXXX)."
                required
            />

            <label class="inline-flex items-center gap-2 text-sm text-[#0F2942] cursor-pointer pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rider->is_active)) class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]">
                <span>Active account (unchecking revokes all rider app tokens)</span>
            </label>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <x-button :href="route('admin.riders.show', $rider)" variant="outline">Cancel</x-button>
                <x-button type="submit" variant="primary">Save Changes</x-button>
            </div>
        </form>
    </x-card>
@endsection
