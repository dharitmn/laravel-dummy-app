<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shopper's account home on the storefront (guard "customer").
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        return view('shop.account.index', ['shopper' => $request->user('customer')]);
    }
}
