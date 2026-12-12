{{-- Shared interactive Permission Manager partial (expects parent Alpine scope with role, selected, defaultsByRole, allowedByRole, isSelf) --}}
<input type="hidden" name="permissions_submitted" value="1" />

<x-card title="Permission Manager" subtitle="Grant or revoke exact capabilities for this account. Changes take effect immediately.">
    <x-slot:actions>
        <span
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-50 text-[#BF360C] ring-1 ring-[#E65100]/20"
            x-text="enabledAllowedCount() + ' / ' + allowedForCurrentRole().length + ' enabled'"
        ></span>
    </x-slot:actions>

    {{-- Role boundary explanation + quick actions --}}
    <div class="mb-5 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-xs text-slate-600 leading-relaxed">
            <template x-if="role === 'admin'">
                <span><strong class="text-[#0F2942]">Admin Account:</strong> Full access to dashboard operations and exclusive rights to create, edit, delete employees &amp; manage permissions.</span>
            </template>
            <template x-if="role === 'manager'">
                <span><strong class="text-[#0F2942]">Manager Account:</strong> Can log into the dashboard, view orders, and assign deliveries. Employee account management is strictly locked to Admins.</span>
            </template>
            <template x-if="role === 'rider'">
                <span><strong class="text-[#0F2942]">Delivery Boy Account:</strong> Uses the Android Delivery App only. Cannot access the dashboard, assign orders, or manipulate accounts.</span>
            </template>
            <template x-if="role === 'customer'">
                <span><strong class="text-[#0F2942]">Customer Account:</strong> Uses the Android Storefront only to order cylinders and track deliveries. No staff permissions apply.</span>
            </template>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 shrink-0" x-show="allowedForCurrentRole().length > 0">
            <button
                type="button"
                x-on:click="resetToDefaults()"
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-[#0F2942] hover:bg-slate-100 transition cursor-pointer"
            >
                Role Defaults
            </button>
            <button
                type="button"
                x-on:click="grantAllAllowed()"
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 transition cursor-pointer"
            >
                Grant All
            </button>
            <button
                type="button"
                x-on:click="revokeAll()"
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 transition cursor-pointer"
            >
                Revoke All
            </button>
        </div>
    </div>

    {{-- Customer info banner --}}
    <div x-show="role === 'customer'" x-cloak class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-6 text-center">
        <p class="text-sm font-semibold text-[#0F2942]">Customer accounts have no dashboard or dispatch permissions</p>
        <p class="text-xs text-slate-500 mt-1">Customers can only place gas orders, view their own order history, and track their assigned delivery boy in the mobile app.</p>
    </div>

    {{-- Permission Groups --}}
    <div x-show="role !== 'customer'" class="space-y-4">
        @foreach($permissionGroups as $groupName => $permissions)
            <div class="rounded-xl border border-slate-200/90 overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50/90 border-b border-slate-200/80 flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#0F2942]">{{ $groupName }}</h3>
                    @if(str_contains($groupName, 'Admin Only'))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-[#BF360C]">Admin Exclusive</span>
                    @elseif(str_contains($groupName, 'Delivery Boy'))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Mobile App</span>
                    @endif
                </div>

                <div class="divide-y divide-slate-100 bg-white">
                    @foreach($permissions as $permission)
                        @php
                            $permValue = $permission->value;
                        @endphp
                        <label
                            class="flex items-start justify-between gap-4 px-4 py-3 transition"
                            :class="isAllowed('{{ $permValue }}') && !isLockedSelf('{{ $permValue }}') ? 'hover:bg-slate-50/80 cursor-pointer' : 'bg-slate-50/50 opacity-65 cursor-not-allowed'"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-[#0F2942]">{{ $permission->label() }}</span>
                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono">{{ $permValue }}</code>
                                    <span
                                        x-show="!isAllowed('{{ $permValue }}')"
                                        x-cloak
                                        class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-200/80 text-slate-600"
                                    >
                                        {{ $permission->isAdminOnly() ? 'Admin Only' : 'Not for this role' }}
                                    </span>
                                    <span
                                        x-show="isLockedSelf('{{ $permValue }}')"
                                        x-cloak
                                        class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800"
                                    >
                                        Required for your session
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $permission->description() }}</p>
                            </div>

                            <div class="pt-0.5 shrink-0">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permValue }}"
                                    :checked="isChecked('{{ $permValue }}')"
                                    :disabled="!isAllowed('{{ $permValue }}') || isLockedSelf('{{ $permValue }}')"
                                    x-on:change="togglePermission('{{ $permValue }}', $event.target.checked)"
                                    class="sr-only peer"
                                />
                                {{-- Ensure locked-self admin permission still submits --}}
                                <template x-if="isLockedSelf('{{ $permValue }}')">
                                    <input type="hidden" name="permissions[]" value="{{ $permValue }}" />
                                </template>
                                <div
                                    class="w-10 h-6 rounded-full transition-colors relative"
                                    :class="isChecked('{{ $permValue }}') ? 'bg-[#E65100]' : 'bg-slate-200'"
                                >
                                    <span
                                        class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow-xs transition-transform"
                                        :class="isChecked('{{ $permValue }}') ? 'translate-x-4' : 'translate-x-0'"
                                    ></span>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</x-card>
