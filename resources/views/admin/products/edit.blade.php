@extends('layouts.admin')

@section('title', 'Edit Product')

@section('content')
    <x-page-header
        :title="'Edit ' . $product->name"
        subtitle="SKU: {{ $product->sku }}"
        :back-url="route('admin.products.index')"
        back-label="All products"
    />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('admin.products._form', ['product' => $product])

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <x-button :href="route('admin.products.index')" variant="outline">Cancel</x-button>
                <x-button type="submit" variant="primary">Save Changes</x-button>
            </div>
        </form>
    </x-card>
@endsection
