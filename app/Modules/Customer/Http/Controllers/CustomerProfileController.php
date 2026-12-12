<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Customer\Http\Requests\UpdateCustomerProfileRequest;
use App\Modules\Customer\Http\Resources\CustomerProfileResource;
use App\Modules\Customer\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class CustomerProfileController extends Controller
{
    use ApiResponses;

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('customerProfile');

        return $this->success(CustomerProfileResource::make($user));
    }

    public function update(UpdateCustomerProfileRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($user, $data): void {
            $user->update([
                'name' => $data['name'],
                'phone' => $data['phone'],
            ]);

            $existing = $user->customerProfile()->first()
                ?? Customer::where('phone', $data['phone'])->whereNull('user_id')->first();

            $profileData = [
                'user_id' => $user->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'area' => $data['area'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
            ];

            if ($existing !== null) {
                $existing->update($profileData);
            } else {
                Customer::create($profileData);
            }
        });

        $user->refresh()->load('customerProfile');

        return $this->success(CustomerProfileResource::make($user), 'Profile updated.');
    }
}
