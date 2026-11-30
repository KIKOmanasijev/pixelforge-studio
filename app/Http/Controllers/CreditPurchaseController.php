<?php

namespace App\Http\Controllers;

use App\Actions\PurchaseCredits;
use App\Http\Requests\StoreCreditPurchaseRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CreditPurchaseController extends Controller
{
    /**
     * Add a credit pack to the user's balance. The purchase is fake: no payment is taken.
     */
    public function store(StoreCreditPurchaseRequest $request, PurchaseCredits $purchaseCredits): RedirectResponse
    {
        $purchase = $purchaseCredits->handle($request->user(), $request->pack());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added :amount in credits.', ['amount' => $purchase->amount->format()])]);

        return back();
    }
}
