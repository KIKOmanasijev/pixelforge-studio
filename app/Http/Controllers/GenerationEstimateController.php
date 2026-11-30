<?php

namespace App\Http\Controllers;

use App\Actions\EstimateGenerationCharge;
use App\Http\Requests\EstimateGenerationRequest;
use Illuminate\Http\JsonResponse;

class GenerationEstimateController extends Controller
{
    /**
     * The most a generation with these options can cost the user, as a decimal US dollar string.
     */
    public function __invoke(EstimateGenerationRequest $request, EstimateGenerationCharge $estimateGenerationCharge): JsonResponse
    {
        return response()->json([
            'estimated_charge' => $estimateGenerationCharge->handle($request->toData())->toDecimal(),
        ]);
    }
}
