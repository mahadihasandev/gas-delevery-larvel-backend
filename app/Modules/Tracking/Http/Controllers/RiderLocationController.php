<?php

namespace App\Modules\Tracking\Http\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Tracking\Actions\RecordRiderLocationsAction;
use App\Modules\Tracking\Http\Requests\StoreRiderLocationsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class RiderLocationController extends Controller
{
    use ApiResponses;

    /** POST /rider/locations: batch of GPS points, accepted only while on duty. */
    public function store(StoreRiderLocationsRequest $request, RecordRiderLocationsAction $action): JsonResponse
    {
        $rider = $request->user();

        if (! $rider->is_on_duty) {
            throw BusinessRuleException::because('Start your duty before sharing location.');
        }

        $saved = $action->execute($rider, $request->validated('points'));

        return $this->success(['saved' => $saved]);
    }
}
