<?php

namespace App\Http\Controllers;

use App\Exceptions\ErpException;
use Closure;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Run a business action; turn business-rule errors into a friendly flash message
     * instead of a 500. Everything else still surfaces as a real error.
     */
    protected function attempt(Closure $action, string $success, ?string $redirectTo = null)
    {
        try {
            $result = $action();
        } catch (ErpException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $redirect = $redirectTo ? redirect($redirectTo) : back();

        return $redirect->with('success', $success);
    }

    protected function user()
    {
        return Auth::user();
    }
}
