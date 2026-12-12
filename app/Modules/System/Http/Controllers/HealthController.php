<?php

namespace App\Modules\System\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class HealthController extends Controller
{
    use ApiResponses;

    public function __invoke(): JsonResponse
    {
        return $this->success([
            'status' => 'ok',
            'environment' => app()->environment(),
        ]);
    }
}
