@extends('layouts.admin')

@section('title', 'Add Product')

@section('content')
    <x-page-header
        title="Add Product"
        subtitle="Add a cylinder refill, new package, or accessory to the catalog."
        :back-url="route('admin.products.index')"
        back-label="All products"
    />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @include('admin.products._form')

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <x-button :href="route('admin.products.index')" variant="outline">Cancel</x-button>
                <x-button type="submit" variant="primary">Create Product</x-button>
            </div>
        </form>
    </x-card>
@endsection
