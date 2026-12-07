<?php

declare(strict_types=1);

namespace App\Modules\Shared\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A business rule refused the action. The message is written for the user.
 * Web requests go back with an error toast; API requests get a 422 envelope.
 * Each module extends this with its own class (CatalogRuleViolation,
 * InventoryRuleViolation) so callers can catch one module's rules.
 */
abstract class BusinessRuleViolation extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => $this->getMessage(),
                'errors' => null,
            ], 422);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
