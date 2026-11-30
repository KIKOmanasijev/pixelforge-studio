<?php

namespace App\Http\Controllers;

use App\Actions\HandlePixelforgeWebhook;
use App\Http\Requests\PixelforgeWebhookRequest;
use Illuminate\Http\Response;

class PixelforgeWebhookController extends Controller
{
    public function __invoke(PixelforgeWebhookRequest $request, HandlePixelforgeWebhook $handlePixelforgeWebhook): Response
    {
        $handlePixelforgeWebhook->handle($request->toData());

        return response()->noContent();
    }
}
