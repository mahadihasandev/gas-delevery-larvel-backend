@extends('layouts.admin')

@section('title', 'Edit '.$employee->name)

@php
    $initialRole = old('role', $employee->role->value);
    $initialPermissions = old('permissions_submitted')
        ? (array) old('permissions', [])
        : $employee->effectivePermissions();
@endphp

@section('content')
    <x-page-header
        :title="'Edit Account — ' . $employee->name"
        :subtitle="$employee->role->label() . ' · ' . ($employee->email ?? 'No email') . ($employee->hasCustomPermissions() ? ' · Custom permissions' : ' · Role defaults')"
        :back-url="route('admin.employees.index')"
        back-label="All accounts"
    >
        <x-slot:actions>
            <x-badge :enum="$employee->role" size="md" :dot="true" />
            @if($employee->is_active)
                <x-badge color="emerald" size="md">Active</x-badge>
            @else
                <x-badge color="rose" size="md">Deactivated</x-badge>
            @endif
        </x-slot:actions>
    </x-page-header>

    <form
        method="POST"
        action="{{ route('admin.employees.update', $employee) }}"
        x-data="{
            role: @js($initialRole),
            selected: @js(array_values($initialPermissions)),
            defaultsByRole: @js($defaultsByRole),
            allowedByRole: @js($allowedByRole),
            isSelf: @js($isSelf),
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
                return this.isSelf && perm === 'employees.manage';
            },
            isChecked(perm) {
                if (this.isLockedSelf(perm)) return true;
                return this.isAllowed(perm) && this.selected.includes(perm);
            },
            togglePermission(perm, checked) {
                if (!this.isAllowed(perm) || this.isLockedSelf(perm)) return;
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
                this.selected = this.isSelf ? ['employees.manage'] : [];
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start"
    >
        @csrf
        @method('PUT')

        {{-- Left Column: Profile, Role, Password, Danger Zone --}}
        <div class="lg:col-span-5 space-y-3">
            <x-card title="Account Details" subtitle="Update profile, role, status, or reset password.">
                <div class="space-y-4">
                    <x-input
                        name="name"
                        label="Full Name"
                        :value="$employee->name"
                        required
                    />

                    <x-input
                        name="email"
                        label="Email Address"
                        type="email"
                        :value="$employee->email"
                        required
                    />

                    <x-input
                        name="phone"
                        label="Mobile Phone"
                        :value="$employee->phone"
                        placeholder="017XXXXXXXX"
                        hint="Bangladeshi 11-digit mobile number."
                    />

                    <div>
                        <label for="role" class="block text-xs font-semibold text-[#0F2942] mb-1.5">
                            Account Type <span class="text-rose-500">*</span>
                        </label>
                        @if($isSelf)
                            <input type="hidden" name="role" value="{{ $employee->role->value }}" />
                            <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-600">
                                {{ $employee->role->label() }} (locked for your own session)
                            </div>
                        @else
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
                        @endif
                        @error('role')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Change Password (Optional)</p>

                        <x-input
                            name="password"
                            label="New Password"
                            type="password"
                            placeholder="Leave blank to keep current password"
                            hint="Min 8 characters with uppercase, lowercase, and a number."
                        />

                        <x-input
                            name="password_confirmation"
                            label="Confirm New Password"
                            type="password"
                            placeholder="Repeat new password"
                        />
                    </div>

                    <div class="pt-2">
                        @if($isSelf)
                            <input type="hidden" name="is_active" value="1" />
                            <p class="text-xs text-slate-500">Your own account stays active while signed in.</p>
                        @else
                            <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    @checked(old('is_active', $employee->is_active))
                                    class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]"
                                />
                                <span class="text-sm font-medium text-[#0F2942]">Account is active</span>
                            </label>
                            <p class="text-[11px] text-slate-500 mt-1">Deactivating immediately revokes web sessions and mobile tokens.</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-button :href="route('admin.employees.index')" variant="outline">Back</x-button>
                    <x-button type="submit" variant="primary">Save Account &amp; Permissions</x-button>
                </div>
            </x-card>

            <x-card title="গুগল অথ ও পুশ নোটিফিকেশন (Google Auth &amp; Push Status)">
                <div class="space-y-3 text-xs">
                    <div class="flex items-center gap-3">
                        @if($employee->google_avatar_url)
                            <img
                                src="{{ $employee->google_avatar_url }}"
                                alt="{{ $employee->name }}"
                                class="w-11 h-11 rounded-full object-cover ring-2 ring-blue-100 shrink-0"
                                referrerpolicy="no-referrer"
                            />
                        @else
                            <div class="w-11 h-11 rounded-full bg-[#0F2942]/10 text-[#0F2942] font-bold text-sm flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($employee->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <x-google-auth-badge :user="$employee" :show-push="true" />
                            <p class="mt-1 text-slate-500 truncate">{{ $employee->authProviderLabel() }}</p>
                        </div>
                    </div>

                    <dl class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-slate-500">গুগল আইডি (Google ID)</dt>
                            <dd class="text-right">
                                @if($employee->google_id)
                                    <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] break-all">{{ $employee->google_id }}</code>
                                @else
                                    <span class="text-slate-400">সংযুক্ত নয় (Not linked)</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">ইমেইল যাচাই (Email Verified)</dt>
                            <dd class="font-semibold {{ $employee->hasVerifiedEmail() ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $employee->hasVerifiedEmail() ? $employee->email_verified_at->format('d M Y, h:i A') : 'অপেক্ষমান (Pending)' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">সর্বশেষ লগইন (Last Login)</dt>
                            <dd class="text-[#0F2942]">
                                {{ $employee->last_login_at ? $employee->last_login_at->format('d M Y, h:i A') : '—' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">পুশ নোটিফিকেশন (FCM Token)</dt>
                            <dd>
                                @if($employee->hasPushToken())
                                    <span class="font-semibold text-emerald-700">সক্রিয় (Active)</span>
                                    @if($employee->fcm_token_updated_at)
                                        <span class="text-slate-400">· {{ $employee->fcm_token_updated_at->diffForHumans() }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">নিবন্ধিত নয় (Not registered)</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </x-card>

            @if(! $isSelf)
                <x-card title="Danger Zone">
                    <p class="text-xs text-slate-500 mb-3">
                        Permanently delete this employee account. Existing historical order records remain intact.
                    </p>
                    <x-button
                        type="button"
                        variant="danger"
                        class="w-full"
                        x-data
                        x-on:click="$dispatch('open-modal', 'delete-this-employee')"
                    >
                        Delete Account
                    </x-button>
                </x-card>
            @endif
        </div>

        {{-- Right Column: Interactive Permission Manager --}}
        <div class="lg:col-span-7">
            @include('admin.employees._permission_manager')
        </div>
    </form>

    @if(! $isSelf)
        <x-modal
            name="delete-this-employee"
            title="Delete {{ $employee->name }}?"
            subtitle="Role: {{ $employee->role->label() }} · {{ $employee->email }}"
        >
            <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="space-y-4">
                @csrf
                @method('DELETE')
                <p class="text-sm text-slate-600">
                    Are you sure you want to permanently delete <strong>{{ $employee->name }}</strong>? This cannot be undone.
                </p>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'delete-this-employee')">Cancel</x-button>
                    <x-button type="submit" variant="danger">Confirm Delete</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
