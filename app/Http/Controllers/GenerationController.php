<?php

namespace App\Http\Controllers;

use App\Actions\CreateGeneration;
use App\Actions\ListGenerations;
use App\Enums\ImageQuality;
use App\Enums\ImageSize;
use App\Http\Requests\ListGenerationsRequest;
use App\Http\Requests\StoreGenerationRequest;
use App\Http\Resources\GenerationResource;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GenerationController extends Controller
{
    /**
     * Show the generate form and the user's generation history.
     */
    public function index(ListGenerationsRequest $request, ListGenerations $listGenerations): Response
    {
        return Inertia::render('generations/Index', [
            'generations' => GenerationResource::collection($listGenerations->handle($request->user())),
            'sizes' => ImageSize::cases(),
            'qualities' => ImageQuality::cases(),
        ]);
    }

    /**
     * Create a generation and submit it to Pixelforge.
     */
    public function store(StoreGenerationRequest $request, CreateGeneration $createGeneration): RedirectResponse
    {
        $createGeneration->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Generation queued.')]);

        return to_route('generations.index');
    }
}
