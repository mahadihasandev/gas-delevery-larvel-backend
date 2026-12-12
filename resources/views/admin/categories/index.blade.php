@extends('layouts.admin')

@section('title', 'App Categories')

@section('content')
    <x-page-header
        title="অ্যাপ ক্যাটাগরি ও অ্যাকর্ডিয়ন (App Categories & Refill Accordions)"
        subtitle="অ্যান্ড্রয়েড অ্যাপের ক্যাটাগরি ও রিফিল অ্যাকর্ডিয়ন তৈরি, এডিট ও ছবি আপলোড করুন।"
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Create New Category / Accordion / Sub-Category --}}
        <x-card class="lg:col-span-1">
            <h2 class="text-base font-semibold text-[#0F2942] mb-4">নতুন ক্যাটাগরি যোগ করুন (Add Category)</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#0F2942] mb-1">Parent Accordion (Optional)</label>
                    <select name="parent_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#E65100] focus:ring-[#E65100]">
                        <option value="">— Top-Level Category / Accordion —</option>
                        @foreach ($categories as $root)
                            <option value="{{ $root->id }}">{{ $root->name }} {{ $root->is_accordion ? '(Accordion)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input name="name" label="Category Name" placeholder="e.g. All Refill Cylinders or Omera 12kg" required />
                <x-input name="subtitle" label="Subtitle (Optional)" placeholder="e.g. All 7 LPG brands • 12–45 kg" />

                <div class="flex items-center gap-2 pt-1">
                    <input id="create_is_accordion" type="checkbox" name="is_accordion" value="1" class="rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]">
                    <label for="create_is_accordion" class="text-sm font-medium text-[#0F2942]">Display as expandable Accordion</label>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-[#0F2942] mb-1">Product Filter</label>
                        <select name="filter_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#E65100] focus:ring-[#E65100]">
                            <option value="refill">Refills</option>
                            <option value="package">New Packages</option>
                            <option value="accessory">Stoves &amp; Pipes</option>
                            <option value="all">All Products</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#0F2942] mb-1">Linked Brand</label>
                        <select name="brand_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#E65100] focus:ring-[#E65100]">
                            <option value="">Any Brand</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <x-input name="search_keyword" label="Search Keyword (Optional)" placeholder="e.g. Stove, Regulator, Commercial" />

                <div>
                    <label class="block text-sm font-medium text-[#0F2942] mb-1">Upload Image (JPG/PNG/WebP)</label>
                    <input type="file" name="image" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-orange-50 file:text-[#E65100] file:font-semibold hover:file:bg-orange-100">
                </div>

                <x-input name="image_url" label="Or Image URL / Path" placeholder="images/categories/..." />
                <x-input name="sort_order" label="Sort Order" type="number" value="0" />

                <div class="pt-2">
                    <x-button type="submit" variant="primary" class="w-full">Save Category</x-button>
                </div>
            </form>
        </x-card>

        {{-- Existing Categories & Nested Accordion Items --}}
        <div class="lg:col-span-2 space-y-4">
            @forelse ($categories as $category)
                <x-card x-data="{ editing: false }">
                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        @if ($category->imageUrl())
                            <img
                                src="{{ $category->imageUrl() }}"
                                alt="{{ $category->name }}"
                                class="w-full sm:w-32 h-24 object-cover rounded-xl bg-slate-100 border border-slate-200 shrink-0"
                            >
                        @endif
                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3 class="font-semibold text-[#0F2942] truncate">{{ $category->name }}</h3>
                                    @if ($category->is_accordion)
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Accordion</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">Grid Card</span>
                                    @endif
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $category->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </div>

                            @if ($category->subtitle)
                                <p class="text-sm text-slate-600">{{ $category->subtitle }}</p>
                            @endif
                            <p class="text-xs text-slate-400">
                                Filter: {{ $category->filter_type }}
                                @if ($category->brand) • Brand: {{ $category->brand->name }} @endif
                                @if ($category->search_keyword) • Keyword: "{{ $category->search_keyword }}" @endif
                                • Order #{{ $category->sort_order }}
                            </p>

                            <div class="pt-2 flex flex-wrap gap-2">
                                <x-button type="button" variant="outline" size="sm" @click="editing = !editing">
                                    <span x-text="editing ? 'Cancel Edit' : 'Edit'"></span>
                                </x-button>
                                <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="outline" size="sm">
                                        {{ $category->is_active ? 'Hide' : 'Activate' }}
                                    </x-button>
                                </form>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category and any nested items?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="outline" size="sm">Delete</x-button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Inline Edit Form for Root Category --}}
                    <form x-show="editing" x-cloak method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" class="mt-4 pt-4 border-t border-slate-100 space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input name="name" label="Name" :value="$category->name" required />
                            <x-input name="subtitle" label="Subtitle" :value="$category->subtitle" />
                            <div>
                                <label class="block text-sm font-medium text-[#0F2942] mb-1">Filter Type</label>
                                <select name="filter_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                    @foreach (['refill' => 'Refills', 'package' => 'New Packages', 'accessory' => 'Stoves & Pipes', 'all' => 'All Products'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected($category->filter_type === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-[#0F2942] mb-1">Linked Brand</label>
                                <select name="brand_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                    <option value="">Any Brand</option>
                                    @foreach ($brands as $brand)
                                        <option value="{{ $brand->id }}" @selected($category->brand_id === $brand->id)>{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-input name="search_keyword" label="Search Keyword" :value="$category->search_keyword" />
                            <x-input name="sort_order" label="Sort Order" type="number" :value="$category->sort_order" />
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-[#0F2942]">
                                <input type="checkbox" name="is_accordion" value="1" @checked($category->is_accordion) class="rounded border-slate-300 text-[#E65100]">
                                Accordion Group
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-[#0F2942]">
                                <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-slate-300 text-[#E65100]">
                                Active
                            </label>
                            <input type="file" name="image" accept="image/*" class="text-xs text-slate-600">
                        </div>
                        <x-button type="submit" variant="primary" size="sm">Update Category</x-button>
                    </form>

                    {{-- Nested Accordion Sub-Categories --}}
                    @if ($category->children->isNotEmpty())
                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Accordion Items ({{ $category->children->count() }})
                            </p>
                            @foreach ($category->children as $child)
                                <div x-data="{ editingChild: false }" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-[#0F2942]">
                                                {{ $child->name }}
                                                <span class="ml-1.5 text-xs font-normal text-slate-500">(#{{ $child->sort_order }})</span>
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                {{ $child->subtitle ?: 'Filter: '.$child->filter_type }}
                                                @if ($child->brand) • {{ $child->brand->name }} @endif
                                                @if ($child->search_keyword) • "{{ $child->search_keyword }}" @endif
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $child->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $child->is_active ? 'Active' : 'Hidden' }}
                                            </span>
                                            <x-button type="button" variant="outline" size="sm" @click="editingChild = !editingChild">Edit</x-button>
                                            <form method="POST" action="{{ route('admin.categories.toggle', $child) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="outline" size="sm">{{ $child->is_active ? 'Hide' : 'Show' }}</x-button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $child) }}" onsubmit="return confirm('Delete this accordion item?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="outline" size="sm">Delete</x-button>
                                            </form>
                                        </div>
                                    </div>

                                    <form x-show="editingChild" x-cloak method="POST" action="{{ route('admin.categories.update', $child) }}" enctype="multipart/form-data" class="mt-3 pt-3 border-t border-slate-200 space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="parent_id" value="{{ $category->id }}">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <x-input name="name" label="Item Name" :value="$child->name" required />
                                            <x-input name="subtitle" label="Subtitle" :value="$child->subtitle" />
                                            <div>
                                                <label class="block text-xs font-medium text-[#0F2942] mb-1">Filter Type</label>
                                                <select name="filter_type" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-sm bg-white">
                                                    @foreach (['refill' => 'Refills', 'package' => 'New Packages', 'accessory' => 'Stoves & Pipes', 'all' => 'All Products'] as $val => $lbl)
                                                        <option value="{{ $val }}" @selected($child->filter_type === $val)>{{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-[#0F2942] mb-1">Brand</label>
                                                <select name="brand_id" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-sm bg-white">
                                                    <option value="">Any Brand</option>
                                                    @foreach ($brands as $brand)
                                                        <option value="{{ $brand->id }}" @selected($child->brand_id === $brand->id)>{{ $brand->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <x-input name="search_keyword" label="Search Keyword" :value="$child->search_keyword" />
                                            <x-input name="sort_order" label="Sort Order" type="number" :value="$child->sort_order" />
                                        </div>
                                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#0F2942]">
                                            <input type="checkbox" name="is_active" value="1" @checked($child->is_active) class="rounded border-slate-300 text-[#E65100]">
                                            Active
                                        </label>
                                        <div>
                                            <x-button type="submit" variant="primary" size="sm">Save Item</x-button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            @empty
                <x-empty-state title="No categories yet" description="Add your first category or accordion group on the left." />
            @endforelse
        </div>
    </div>
@endsection
