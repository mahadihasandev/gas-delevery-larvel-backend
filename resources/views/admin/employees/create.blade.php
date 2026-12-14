@extends('layouts.admin')

@section('title', 'Create Account')

@php
    $initialRole = old('role', 'manager');
    $initialPermissions = old('permissions_submitted')
        ? (array) old('permissions', [])
        : ($defaultsByRole[$initialRole] ?? []);
@endphp

@section('content')
    <x-page-header
        title="Create Account"
        subtitle="Create a new Admin, Manager, Delivery Man, or Customer account and configure its exact permissions."
        :back-url="route('admin.employees.index')"
        back-label="All accounts"
    />

    <form
        method="POST"
        action="{{ route('admin.employees.store') }}"
        x-data="{
            role: @js($initialRole),
            selected: @js(array_values($initialPermissions)),
            defaultsByRole: @js($defaultsByRole),
            allowedByRole: @js($allowedByRole),
            isSelf: false,
            onRoleChange(newRole) {
                this.role = newRole;
                this.selected = [...(this.defaultsByRole[newRole] || [])];
            },
            allowedForCurrentRole() {
                return this.allowedByRole[this.role] || [];
            },
            isAllowed(perm) {
                return this.allowedForCurrentRole().includes(perm);
            },
            isLockedSelf(perm) {
                return false;
            },
            isChecked(perm) {
                return this.isAllowed(perm) && this.selected.includes(perm);
            },
            togglePermission(perm, checked) {
                if (!this.isAllowed(perm)) return;
                if (checked && !this.selected.includes(perm)) {
                    this.selected.push(perm);
                } else if (!checked) {
                    this.selected = this.selected.filter(p => p !== perm);
                }
            },
            enabledAllowedCount() {
                const allowed = this.allowedForCurrentRole();
                return this.selected.filter(p => allowed.includes(p)).length;
            },
            resetToDefaults() {
                this.selected = [...(this.defaultsByRole[this.role] || [])];
            },
            grantAllAllowed() {
                this.selected = [...this.allowedForCurrentRole()];
            },
            revokeAll() {
                this.selected = [];
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start"
    >
        @csrf

        {{-- Left Column: Account Info --}}
        <div class="lg:col-span-5 space-y-3">
            <x-card title="Account Details" subtitle="Login credentials and account role.">
                <div class="space-y-4">
                    <x-input
                        name="name"
                        label="Full Name"
                        placeholder="e.g. Hasan Mahmud"
                        required
                    />

                    <x-input
                        name="email"
                        label="Email Address"
                        type="email"
                        placeholder="manager@gasdelivery.test"
                        required
                    />

                    <x-input
                        name="phone"
                        label="Mobile Phone (Optional for Admin/Manager)"
                        placeholder="017XXXXXXXX"
                        hint="Bangladeshi 11-digit mobile number."
                    />

                    <div>
                        <label for="role" class="block text-xs font-semibold text-[#0F2942] mb-1.5">
                            Account Type <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="role"
                            name="role"
                            x-model="role"
                            x-on:change="onRoleChange($event.target.value)"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#0F2942] focus:border-[#E65100] focus:ring-2 focus:ring-[#E65100]/20 outline-none transition"
                            required
                        >
                            @foreach($roles as $r)
                                <option value="{{ $r->value }}">{{ $r->label() }} — {{ $r->value }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-input
                        name="password"
                        label="Password"
                        type="password"
                        hint="Min 8 characters with uppercase, lowercase, and a number."
                        required
                    />

                    <x-input
                        name="password_confirmation"
                        label="Confirm Password"
                        type="password"
                        required
                    />

                    <label class="flex items-center gap-2.5 pt-1 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', true))
                            class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]"
                        />
                        <span class="text-sm font-medium text-[#0F2942]">Account is active (can sign in immediately)</span>
                    </label>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-button :href="route('admin.employees.index')" variant="outline">Cancel</x-button>
                    <x-button type="submit" variant="primary">Create Account</x-button>
                </div>
            </x-card>
        </div>

        {{-- Right Column: Interactive Permission Manager --}}
        <div class="lg:col-span-7">
            @include('admin.employees._permission_manager')
        </div>
    </form>
@endsection
