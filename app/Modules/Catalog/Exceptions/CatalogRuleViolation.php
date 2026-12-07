<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A catalog business rule refused the action (for example deleting a category that
 * still has products, or publishing a product without an active variant).
 * Web requests go back with an error toast; API requests get a 422 envelope.
 */
class CatalogRuleViolation extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $this->getMessage(),
                'errors' => null,
            ], 422);
        }

        return back()->with('error', $this->getMessage());
    }
}
