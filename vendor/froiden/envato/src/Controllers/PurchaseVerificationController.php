<?php

namespace Froiden\Envato\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;

class PurchaseVerificationController extends Controller
{
    /**
     * Redirect verification requests to login page
     */
    public function verifyPurchase(): RedirectResponse
    {
        return redirect()->route('login');
    }

    /**
     * Handle purchase verification post request
     */
    public function purchaseVerified()
    {
        return redirect()->route('login');
    }

    /**
     * Hide review modal
     */
    public function hideReviewModal($type)
    {
        return redirect()->route('login');
    }
}
