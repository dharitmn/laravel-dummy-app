<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shopper token was refused (expired, revoked after a password change, or signed out
 * on the server). The app forgets it and asks the shopper to sign in again.
 */
class SignInRequired extends RuntimeException
{
    public function render(): Response
    {
        return redirect()->route('app.login')->with('error', 'Please sign in again.');
    }
}
