<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Review\Enums\ReviewStatus;
use App\Modules\Review\Models\ProductReview;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin review moderation under /admin/reviews (decision D11). Viewing needs reviews.view,
 * approving or rejecting needs reviews.moderate (ProductReviewPolicy).
 */
class ReviewController extends Controller
{
    use AuthorizesRequests;

    public const PER_PAGE = 20;

    public function __construct(protected ReviewService $reviews)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ProductReview::class);

        $status = ReviewStatus::tryFrom((string) $request->query('status', ReviewStatus::Pending->value));
        $search = trim((string) $request->query('q', ''));

        $reviews = ProductReview::query()
            ->with(['product:id,name,slug', 'shopper:id,name,email', 'moderator:id,name', 'orderItem.order:id,uuid,number'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($search !== '', fn ($query) => $query->whereHas('product', fn ($q) => $q->withTrashed()->where('name', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('reviews.index', [
            'reviews' => $reviews,
            'status' => $status,
            'search' => $search,
            'pendingCount' => ProductReview::query()->where('status', ReviewStatus::Pending->value)->count(),
        ]);
    }

    public function approve(Request $request, ProductReview $review): RedirectResponse
    {
        $this->authorize('moderate', $review);
        $this->reviews->approve($review, $request->user(), $this->note($request));

        return back()->with('success', 'Review approved and published.');
    }

    public function reject(Request $request, ProductReview $review): RedirectResponse
    {
        $this->authorize('moderate', $review);
        $this->reviews->reject($review, $request->user(), $this->note($request));

        return back()->with('success', 'Review rejected. It is not shown to customers.');
    }

    private function note(Request $request): ?string
    {
        return $request->validate(['note' => ['nullable', 'string', 'max:255']])['note'] ?? null;
    }
}
