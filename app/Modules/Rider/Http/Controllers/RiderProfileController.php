<?php

namespace App\Modules\Rider\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Rider\Actions\GetRiderDailySummaryAction;
use App\Modules\Rider\Actions\SetRiderDutyAction;
use App\Modules\Rider\Http\Resources\RiderProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RiderProfileController extends Controller
{
    use ApiResponses;

    /** GET /rider/me */
    public function me(Request $request): JsonResponse
    {
        return $this->success(RiderProfileResource::make($request->user()));
    }

    /** GET /rider/summary/today */
    public function summary(Request $request, GetRiderDailySummaryAction $action): JsonResponse
    {
        return $this->success($action->execute($request->user()));
    }

    /** POST /rider/duty/start */
    public function startDuty(Request $request, SetRiderDutyAction $action): JsonResponse
    {
        $rider = $action->execute($request->user(), true);

        return $this->success(RiderProfileResource::make($rider), 'You are on duty.');
    }

    /** POST /rider/duty/end */
    public function endDuty(Request $request, SetRiderDutyAction $action): JsonResponse
    {
        $rider = $action->execute($request->user(), false);

        return $this->success(RiderProfileResource::make($rider), 'You are off duty.');
    }
}
