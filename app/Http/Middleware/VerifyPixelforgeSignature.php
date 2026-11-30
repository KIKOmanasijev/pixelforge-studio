<?php

namespace App\Http\Middleware;

use App\ValueObjects\WebhookSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPixelforgeSignature
{
    /**
     * Reject webhooks that are not signed with our Pixelforge signing secret.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signature = WebhookSignature::fromHeader((string) $request->header('Pixelforge-Signature'));

        abort_unless(
            $signature->isValid($request->getContent(), (string) config('services.pixelforge.webhook_secret'), now()),
            Response::HTTP_FORBIDDEN,
            'Invalid Pixelforge signature.',
        );

        return $next($request);
    }
}
