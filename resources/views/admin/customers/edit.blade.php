@extends('layouts.admin')

@section('title', 'Edit Customer — '.$customer->name)

@section('content')
    <x-page-header
        :title="'Edit Customer: ' . $customer->name"
        subtitle="Updating address or phone here updates future orders; past orders keep their address snapshot."
        :back-url="route('admin.customers.show', $customer)"
        back-label="Customer profile"
    />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="name" label="Customer Name" :value="$customer->name" required />
                <x-input name="phone" label="Primary Mobile" type="tel" :value="$customer->phone" required />
                <x-input name="alt_phone" label="Alternate Mobile" type="tel" :value="$customer->alt_phone" />
                <x-input name="area" label="Dhaka Area" :value="$customer->area" />

                <div class="sm:col-span-2">
                    <x-textarea name="address" label="Delivery Address" :value="$customer->address" rows="2" required />
                </div>

                <div class="sm:col-span-2">
                    <x-input name="landmark" label="Landmark" :value="$customer->landmark" />
                </div>

                <x-input name="lat" label="Latitude (Optional)" type="number" step="0.0000001" :value="$customer->lat" />
                <x-input name="lng" label="Longitude (Optional)" type="number" step="0.0000001" :value="$customer->lng" />

                <div class="sm:col-span-2">
                    <x-textarea name="notes" label="Notes" :value="$customer->notes" rows="2" />
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <x-button :href="route('admin.customers.show', $customer)" variant="outline">Cancel</x-button>
                <x-button type="submit" variant="primary">Save Customer</x-button>
            </div>
        </form>
    </x-card>
@endsection
