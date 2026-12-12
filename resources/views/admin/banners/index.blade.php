@extends('layouts.admin')

@section('title', 'Home Banners')

@section('content')
    <x-page-header
        title="হোম ব্যানার (App Home Banners)"
        subtitle="অ্যান্ড্রয়েড অ্যাপের উপরে ৫ সেকেন্ড পরপর স্লাইড হওয়া ব্যানার ছবি আপলোড ও এডিট করুন।"
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <x-card class="lg:col-span-1">
            <h2 class="text-base font-semibold text-[#0F2942] mb-4">নতুন ব্যানার যোগ (Add New Banner)</h2>
            <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <x-input name="title" label="Headline" placeholder="e.g. Fast 12 kg Refill Delivery" required />
                <x-input name="tag" label="Top Tag (Optional)" placeholder="e.g. TODAY'S OFFER" />
                <x-input name="subtitle" label="Subtitle (Optional)" placeholder="e.g. All 7 LPG brands across Dhaka" />
                <x-input name="cta_label" label="Button Label (Optional)" placeholder="e.g. Order Refill" />

                <div>
                    <label class="block text-sm font-medium text-[#0F2942] mb-1">Tap Action</label>
                    <select name="action_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#E65100] focus:ring-[#E65100]">
                        <option value="refill">Filter Refill Cylinders</option>
                        <option value="package">Filter New Cylinder Packages</option>
                        <option value="accessories">Filter Stoves &amp; Pipes</option>
                        <option value="orders">Open My Orders</option>
                        <option value="none">No Action</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#0F2942] mb-1">Upload Banner Image (JPG/PNG/WebP)</label>
                    <input type="file" name="image" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-orange-50 file:text-[#E65100] file:font-semibold hover:file:bg-orange-100">
                </div>

                <x-input name="image_url" label="Or Image URL / Path" placeholder="https://... or images/banners/..." />
                <x-input name="sort_order" label="Sort Order" type="number" value="0" />

                <div class="pt-2">
                    <x-button type="submit" variant="primary" class="w-full">Upload &amp; Publish Banner</x-button>
                </div>
            </form>
        </x-card>

        <div class="lg:col-span-2 space-y-4">
            @forelse ($banners as $banner)
                <x-card>
                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        <img
                            src="{{ $banner->imageUrl() }}"
                            alt="{{ $banner->title }}"
                            class="w-full sm:w-44 h-28 object-cover rounded-xl bg-slate-100 border border-slate-200 shrink-0"
                        >
                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-semibold text-[#0F2942] truncate">{{ $banner->title }}</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $banner->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $banner->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </div>
                            @if ($banner->tag)
                                <p class="text-xs font-semibold uppercase tracking-wide text-[#E65100]">{{ $banner->tag }}</p>
                            @endif
                            @if ($banner->subtitle)
                                <p class="text-sm text-slate-600">{{ $banner->subtitle }}</p>
                            @endif
                            <p class="text-xs text-slate-400">Action: {{ $banner->action_type }} • Order #{{ $banner->sort_order }}</p>

                            <div class="pt-2 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="outline" size="sm">
                                        {{ $banner->is_active ? 'Hide' : 'Activate' }}
                                    </x-button>
                                </form>
                                <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="outline" size="sm">Delete</x-button>
                                </form>
                            </div>
                        </div>
                    </div>
                </x-card>
            @empty
                <x-empty-state title="No banners yet" description="Add your first sliding banner using the form on the left." />
            @endforelse
        </div>
    </div>
@endsection
