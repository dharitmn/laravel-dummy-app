<?php

declare(strict_types=1);

namespace App\Modules\Cart\Support;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Shared\Enums\TokenAudience;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\Auth\AuthenticationException;

/**
 * Who owns the cart for this request: a signed-in shopper (bearer token), or a guest
 * identified by the X-Cart-Token header. A bearer token that is invalid answers 401; a
 * staff token answers 403, the same as the audience middleware.
 */
final class CartContext
{
    public const HEADER = 'X-Cart-Token';

    public function __construct(
        public readonly ?ShopperAccount $shopper,
        public readonly ?string $guestToken,
    ) {
    }

    public static function from(Request $request): self
    {
        $user = $request->user('sanctum');

        if ($user === null && $request->bearerToken() !== null) {
            throw new AuthenticationException();
        }

        if ($user !== null) {
            $token = $user->currentAccessToken();
            $isShopper = $user instanceof ShopperAccount
                && ($token instanceof TransientToken || $token?->can(TokenAudience::Shopper->value));

            if (! $isShopper) {
                throw new AccessDeniedHttpException('This account cannot access this resource.');
            }

            return new self($user, $request->header(self::HEADER));
        }

        return new self(null, $request->header(self::HEADER));
    }
}
