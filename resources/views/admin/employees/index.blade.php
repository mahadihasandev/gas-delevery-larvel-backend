@extends('layouts.admin')

@section('title', 'Employees & Permissions')

@php
    use App\Modules\Auth\Enums\UserRole;
@endphp

@section('content')
    <x-page-header
        title="কর্মী ও অনুমতি (Employees & Account Permissions)"
        subtitle="অ্যাডমিন কন্ট্রোল সেন্টার — ৪ ধরনের অ্যাকাউন্ট তৈরি, এডিট, ডিলিট ও পারমিশন পরিচালনা করুন।"
    >
        <x-slot:actions>
            <x-button :href="route('admin.employees.create')" variant="primary" size="md">
                + নতুন অ্যাকাউন্ট (Create Account)
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- 4 Account Type Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 mb-3">
        <a href="{{ route('admin.employees.index', ['role' => 'admin']) }}" class="block group">
            <x-stat-card
                label="অ্যাডমিন (Admins)"
                :value="number_format($roleCounts['admin'])"
                sublabel="সম্পূর্ণ নিয়ন্ত্রণ ও অনুমতি"
                tone="orange"
            />
        </a>
        <a href="{{ route('admin.employees.index', ['role' => 'manager']) }}" class="block group">
            <x-stat-card
                label="ম্যানেজার (Managers)"
                :value="number_format($roleCounts['manager'])"
                sublabel="অর্ডার ও ডেলিভারি নির্ধারণ"
                tone="sky"
            />
        </a>
        <a href="{{ route('admin.employees.index', ['role' => 'rider']) }}" class="block group">
            <x-stat-card
                label="ডেলিভারি ম্যান (Delivery Men)"
                :value="number_format($roleCounts['rider'])"
                sublabel="মোবাইল ডেলিভারি অ্যাপ"
                tone="emerald"
            />
        </a>
        <a href="{{ route('admin.employees.index', ['role' => 'customer']) }}" class="block group">
            <x-stat-card
                label="কাস্টমার (Customers)"
                :value="number_format($roleCounts['customer'])"
                sublabel="অর্ডারিং কাস্টমার অ্যাপ"
                tone="navy"
            />
        </a>
    </div>

    {{-- Filter Bar --}}
    <x-card class="mb-3">
        <form method="GET" action="{{ route('admin.employees.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <x-input
                name="search"
                label="Search Account"
                :value="$filters['search']"
                placeholder="Name, email, or phone"
            />

            <x-select
                name="role"
                label="Account Type"
                placeholder="All 4 roles ({{ $roleCounts['all'] }})"
                :selected="$filters['role']"
                :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()"
            />

            <x-select
                name="status"
                label="Status"
                placeholder="All statuses"
                :selected="$filters['status']"
                :options="['active' => 'Active only', 'inactive' => 'Deactivated only']"
            />

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" class="flex-1">Filter</x-button>
                @if(array_filter($filters))
                    <x-button :href="route('admin.employees.index')" variant="outline">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Accounts Table --}}
    <x-card :padding="false">
        @if($employees->isEmpty())
            <x-empty-state
                title="No accounts match your filters"
                description="Try clearing your filters or create a new employee account."
            >
                <x-button :href="route('admin.employees.create')" size="sm">+ Create Account</x-button>
            </x-empty-state>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Account</th>
                            <th class="px-4 py-3.5 text-left">Role</th>
                            <th class="px-4 py-3.5 text-left">গুগল অথ ও পুশ (Auth &amp; Push)</th>
                            <th class="px-4 py-3.5 text-left">Status</th>
                            <th class="px-4 py-3.5 text-left">Permissions</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($employees as $employee)
                            @php
                                $isSelf = auth()->id() === $employee->id;
                                $effectivePerms = $employee->effectivePermissions();
                                $isCustom = $employee->hasCustomPermissions();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        @if($employee->google_avatar_url)
                                            <img
                                                src="{{ $employee->google_avatar_url }}"
                                                alt="{{ $employee->name }}"
                                                class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200 shrink-0"
                                                referrerpolicy="no-referrer"
                                            />
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-[#0F2942]/10 text-[#0F2942] font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($employee->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('admin.employees.edit', $employee) }}" class="font-semibold text-[#0F2942] hover:text-[#E65100]">
                                                    {{ $employee->name }}
                                                </a>
                                                @if($isSelf)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-[#BF360C]">You</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-slate-500">
                                                {{ $employee->email ?? 'No email' }}
                                                @if($employee->phone)
                                                    · <x-phone-link :phone="$employee->phone" />
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <x-badge :enum="$employee->role" size="sm" :dot="true" />
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <x-google-auth-badge :user="$employee" :show-push="true" :show-id="true" />
                                    @if($employee->last_login_at)
                                        <div class="mt-1 text-[11px] text-slate-400">
                                            Last login {{ $employee->last_login_at->diffForHumans() }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if(! $employee->is_active)
                                        <x-badge color="rose" size="xs">Deactivated</x-badge>
                                    @elseif($employee->isRider() && $employee->is_on_duty)
                                        <x-badge color="emerald" size="xs" :dot="true">Active · On Duty</x-badge>
                                    @else
                                        <x-badge color="emerald" size="xs">Active</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($employee->role === UserRole::Customer)
                                        <span class="text-xs text-slate-400">Storefront only</span>
                                    @elseif($isCustom)
                                        <x-badge color="amber" size="xs">Custom · {{ count($effectivePerms) }} perms</x-badge>
                                    @else
                                        <x-badge color="slate" size="xs">Role Defaults ({{ count($effectivePerms) }})</x-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button :href="route('admin.employees.edit', $employee)" variant="outline" size="xs">
                                            Edit &amp; Permissions
                                        </x-button>

                                        @if(! $isSelf)
                                            <form method="POST" action="{{ route('admin.employees.toggle', $employee) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" :variant="$employee->is_active ? 'ghost' : 'success'" size="xs">
                                                    {{ $employee->is_active ? 'Deactivate' : 'Activate' }}
                                                </x-button>
                                            </form>

                                            <x-button
                                                type="button"
                                                variant="danger"
                                                size="xs"
                                                x-data
                                                x-on:click="$dispatch('open-modal', 'delete-employee-{{ $employee->id }}')"
                                            >
                                                Delete
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($employees as $employee)
                    @php
                        $isSelf = auth()->id() === $employee->id;
                        $effectivePerms = $employee->effectivePermissions();
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.employees.edit', $employee) }}" class="font-bold text-sm text-[#0F2942]">
                                        {{ $employee->name }}
                                    </a>
                                    @if($isSelf)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-[#BF360C]">You</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $employee->email }}</p>
                                @if($employee->phone)
                                    <div class="text-xs mt-0.5"><x-phone-link :phone="$employee->phone" /></div>
                                @endif
                            </div>
                            <x-badge :enum="$employee->role" size="xs" :dot="true" />
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            @if($employee->is_active)
                                <x-badge color="emerald" size="xs">Active</x-badge>
                            @else
                                <x-badge color="rose" size="xs">Deactivated</x-badge>
                            @endif

                            <span class="text-slate-500">
                                {{ $employee->hasCustomPermissions() ? 'Custom' : 'Default' }} ({{ count($effectivePerms) }} perms)
                            </span>
                        </div>

                        <div>
                            <x-google-auth-badge :user="$employee" :show-push="true" :show-id="true" />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <x-button :href="route('admin.employees.edit', $employee)" variant="outline" size="xs">
                                Edit &amp; Permissions
                            </x-button>
                            @if(! $isSelf)
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="xs"
                                    x-data
                                    x-on:click="$dispatch('open-modal', 'delete-employee-{{ $employee->id }}')"
                                >
                                    Delete
                                </x-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($employees->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $employees->links() }}
                </div>
            @endif
        @endif
    </x-card>

    {{-- Delete Confirmation Modals --}}
    @foreach($employees as $employee)
        @if(auth()->id() !== $employee->id)
            <x-modal
                name="delete-employee-{{ $employee->id }}"
                title="Delete {{ $employee->name }}?"
                subtitle="Role: {{ $employee->role->label() }} · {{ $employee->email }}"
            >
                <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="space-y-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm text-slate-600">
                        Are you sure you want to permanently delete <strong>{{ $employee->name }}</strong>? All active dashboard sessions and mobile API tokens will be revoked immediately.
                    </p>
                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'delete-employee-{{ $employee->id }}')">Cancel</x-button>
                        <x-button type="submit" variant="danger">Delete Account</x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
@endsection
