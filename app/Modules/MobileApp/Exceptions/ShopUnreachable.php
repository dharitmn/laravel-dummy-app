<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shop's server could not be reached (no connection, a timeout or a server error).
 * Pages that can be shown from the offline cache catch it; anything else lands here.
 */
class ShopUnreachable extends RuntimeException
{
    public function render(Request $request): Response
    {
        $message = 'You are offline or the shop cannot be reached. Check your connection and try again.';

        if ($request->isMethod('GET')) {
            return response()->view('app.offline', ['message' => $message], 503);
        }

        return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))
            ->with('error', $message);
    }
}
