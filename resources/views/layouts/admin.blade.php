<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('gasdelivery.business_name', 'GasDelivery') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-[#0F2942]" x-data="{ sidebarOpen: false }">
    <div class="min-h-full flex">
        {{-- Mobile backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-on:click="sidebarOpen = false"
            x-cloak
            class="fixed inset-0 z-40 bg-[#0A1D30]/60 lg:hidden"
        ></div>

        {{-- Sidebar (desktop fixed + mobile drawer) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F2942] text-slate-200 flex flex-col transition-transform duration-200 ease-out lg:static lg:shrink-0"
        >
            {{-- Brand --}}
            <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                <a href="{{ route(auth()->user()->firstPermittedDashboardRoute()) }}" class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#E65100] text-white flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" />
                        </svg>
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-bold text-white tracking-tight">গ্যাস ডেলিভারি (GasDelivery)</span>
                        <span class="block text-[11px] text-slate-400">ঢাকা এলপিজি • {{ auth()->user()->role->label() }}</span>
                    </div>
                </a>
                <button
                    type="button"
                    x-on:click="sidebarOpen = false"
                    class="lg:hidden text-slate-400 hover:text-white p-1 rounded-lg cursor-pointer"
                    aria-label="Close menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @php
                $currentUser = auth()->user();
                $allNav = [
                    [
                        'label' => 'ওভারভিউ (Overview)',
                        'route' => 'admin.dashboard',
                        'permission' => 'dashboard.view',
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />',
                    ],
                    [
                        'label' => 'অর্ডার (Orders)',
                        'route' => 'admin.orders.index',
                        'permission' => 'orders.view',
                        'active' => request()->routeIs('admin.orders.*'),
                        'badge' => ($sidebarCounts['active_orders'] ?? 0) > 0 ? $sidebarCounts['active_orders'] : null,
                        'badgeClass' => 'bg-white/15 text-white',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />',
                    ],
                    [
                        'label' => 'লাইভ ম্যাপ (Live Tracking)',
                        'route' => 'admin.tracking.index',
                        'permission' => 'tracking.view',
                        'active' => request()->routeIs('admin.tracking.*'),
                        'badge' => ($sidebarCounts['riders_on_duty'] ?? 0) > 0 ? $sidebarCounts['riders_on_duty'].' live' : null,
                        'badgeClass' => 'bg-emerald-500/20 text-emerald-300',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />',
                    ],
                    [
                        'label' => "আজকের দাম (Today's Prices)",
                        'route' => 'admin.prices.index',
                        'permission' => 'prices.manage',
                        'active' => request()->routeIs('admin.prices.*'),
                        'badge' => ($sidebarCounts['stale_prices'] ?? 0) > 0 ? $sidebarCounts['stale_prices'].' বাকি' : null,
                        'badgeClass' => 'bg-amber-500/25 text-amber-200',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    ],
                    [
                        'label' => 'পণ্য (Products)',
                        'route' => 'admin.products.index',
                        'permission' => 'products.manage',
                        'active' => request()->routeIs('admin.products.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />',
                    ],
                    [
                        'label' => 'গ্যাস ব্র্যান্ড (Gas Brands)',
                        'route' => 'admin.brands.index',
                        'permission' => 'brands.manage',
                        'active' => request()->routeIs('admin.brands.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />',
                    ],
                    [
                        'label' => 'ক্যাটাগরি (Categories)',
                        'route' => 'admin.categories.index',
                        'permission' => 'categories.manage',
                        'active' => request()->routeIs('admin.categories.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />',
                    ],
                    [
                        'label' => 'হোম ব্যানার (Banners)',
                        'route' => 'admin.banners.index',
                        'permission' => 'banners.manage',
                        'active' => request()->routeIs('admin.banners.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z" />',
                    ],
                    [
                        'label' => 'রাইডার ও ক্যাশ (Riders)',
                        'route' => 'admin.riders.index',
                        'permission' => 'riders.view',
                        'active' => request()->routeIs('admin.riders.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />',
                    ],
                    [
                        'label' => 'বিকাশ পেমেন্ট (bKash)',
                        'route' => 'admin.payments.index',
                        'permission' => 'payments.view',
                        'active' => request()->routeIs('admin.payments.*'),
                        'badge' => ($sidebarCounts['pending_bkash'] ?? 0) > 0 ? $sidebarCounts['pending_bkash'] : null,
                        'badgeClass' => 'bg-[#E65100] text-white',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />',
                    ],
                    [
                        'label' => 'কাস্টমার (Customers)',
                        'route' => 'admin.customers.index',
                        'permission' => 'customers.view',
                        'active' => request()->routeIs('admin.customers.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />',
                    ],
                    [
                        'label' => 'কর্মী ও রোল (Employees & Roles)',
                        'route' => 'admin.employees.index',
                        'permission' => 'employees.manage',
                        'adminOnly' => true,
                        'active' => request()->routeIs('admin.employees.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />',
                    ],
                ];

                $nav = array_values(array_filter($allNav, static function (array $item) use ($currentUser): bool {
                    if ($currentUser === null) {
                        return false;
                    }
                    if (! empty($item['adminOnly']) && ! $currentUser->isAdmin()) {
                        return false;
                    }

                    return $currentUser->hasPermission($item['permission']);
                }));
            @endphp

            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Sidebar">
                @foreach($nav as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'group flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium transition',
                            'bg-white/12 text-white shadow-xs ring-1 ring-white/10' => $item['active'],
                            'text-slate-300 hover:bg-white/7 hover:text-white' => ! $item['active'],
                        ])
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg
                                @class([
                                    'w-5 h-5 shrink-0 transition',
                                    'text-[#E65100]' => $item['active'],
                                    'text-slate-400 group-hover:text-white' => ! $item['active'],
                                ])
                                fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"
                            >
                                {!! $item['icon'] !!}
                            </svg>
                            <span class="truncate">{{ $item['label'] }}</span>
                        </span>
                        @if(! empty($item['badge']))
                            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $item['badgeClass'] }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            {{-- Signed-in owner + logout --}}
            <div class="p-4 border-t border-white/10 bg-[#0A1D30]/60 shrink-0">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-full bg-[#E65100]/20 text-[#FF8A50] border border-[#E65100]/40 flex items-center justify-center font-bold text-sm shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</p>
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-white/12 text-slate-200 shrink-0">
                                {{ auth()->user()->role->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-white/8 hover:bg-white/15 transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        লগ আউট (Sign out)
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main column --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        x-on:click="sidebarOpen = true"
                        class="lg:hidden -ml-1 p-2 rounded-xl text-slate-600 hover:bg-slate-100 cursor-pointer"
                        aria-label="Open menu"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>তারিখ (Dhaka): {{ now()->format('d/m/Y') }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    @if(auth()->user()->hasPermission('orders.create'))
                        <x-button :href="route('admin.orders.create')" size="sm" variant="primary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>নতুন অর্ডার (New Order)</span>
                        </x-button>
                    @endif
                </div>
            </header>

            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <x-flash />
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
