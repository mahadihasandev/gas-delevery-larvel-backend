@extends('layouts.admin')

@section('title', 'Brands')

@section('content')
    <x-page-header
        title="গ্যাস ব্র্যান্ড (Products &amp; Brands)"
        subtitle="পণ্য ও অর্ডারে ব্যবহৃত এলপিজি সিলিন্ডার ব্র্যান্ড পরিচালনা করুন।"
    >
        <x-slot:actions>
            <x-button :href="route('admin.products.create')" variant="outline" size="sm">
                + নতুন পণ্য (Add Product)
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Sub-nav tabs --}}
    <div class="mb-5 border-b border-slate-200 flex items-center gap-6 text-sm font-semibold">
        <a href="{{ route('admin.products.index') }}" class="pb-3 border-b-2 border-transparent text-slate-500 hover:text-[#0F2942] transition">
            পণ্য (Products)
        </a>
        <a href="{{ route('admin.brands.index') }}" class="pb-3 border-b-2 border-[#E65100] text-[#E65100]">
            ব্র্যান্ড (Brands {{ $brands->total() }})
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        <div class="lg:col-span-4">
            <x-card title="নতুন ব্র্যান্ড (Add Brand)" subtitle="যেমন: বসুন্ধরা, ওমেরা, যমুনা">
                <form method="POST" action="{{ route('admin.brands.store') }}" class="space-y-4">
                    @csrf
                    <x-input name="name" label="ব্র্যান্ডের নাম (Brand Name)" placeholder="যেমন: Petromax" required />

                    <label class="inline-flex items-center gap-2 text-sm text-[#0F2942] cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]">
                        <span>সক্রিয় ব্র্যান্ড (Active brand)</span>
                    </label>

                    <x-button type="submit" variant="primary" class="w-full">ব্র্যান্ড যোগ করুন (Add Brand)</x-button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-8">
            <x-card title="All Brands" :padding="false">
                @if($brands->isEmpty())
                    <x-empty-state title="No brands yet" description="Add your first LPG brand on the left." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($brands as $brand)
                            <div class="p-4 sm:px-5 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="font-semibold text-[#0F2942]">{{ $brand->name }}</span>
                                        <x-badge :color="$brand->is_active ? 'emerald' : 'slate'" size="xs">
                                            {{ $brand->is_active ? 'Active' : 'Inactive' }}
                                        </x-badge>
                                    </div>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        {{ $brand->products_count }} {{ $brand->products_count === 1 ? 'product' : 'products' }} · slug: {{ $brand->slug }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        x-data
                                        x-on:click="$dispatch('open-modal', 'edit-brand-{{ $brand->id }}')"
                                    >
                                        Rename
                                    </x-button>
                                    <form method="POST" action="{{ route('admin.brands.toggle', $brand) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="ghost" size="xs">
                                            {{ $brand->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-button>
                                    </form>
                                    @if($brand->products_count === 0)
                                        <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Delete brand {{ $brand->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="xs">Delete</x-button>
                                        </form>
                                    @endif
                                </div>

                                <x-modal name="edit-brand-{{ $brand->id }}" title="Edit Brand">
                                    <form method="POST" action="{{ route('admin.brands.update', $brand) }}" class="space-y-4">
                                        @csrf
                                        @method('PUT')
                                        <x-input name="name" label="Brand Name" :value="$brand->name" required />
                                        <div class="flex justify-end gap-2">
                                            <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'edit-brand-{{ $brand->id }}')">Cancel</x-button>
                                            <x-button type="submit" variant="primary">Save Brand</x-button>
                                        </div>
                                    </form>
                                </x-modal>
                            </div>
                        @endforeach
                    </div>

                    @if($brands->hasPages())
                        <div class="px-5 py-4 border-t border-slate-100">
                            {{ $brands->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>
    </div>
@endsection
