{{-- Product reviews (decision D11). Expects $product, $rating, $reviews, $reviewItems, $ownReview, $reviewEligibility. --}}
@php
    $stars = fn (float|int|null $value) => str_repeat('★', (int) round((float) $value)).str_repeat('☆', 5 - (int) round((float) $value));
    $tz = config('shop.timezone');
@endphp

<section id="reviews" class="mt-12 border-t border-gray-200 pt-8" aria-labelledby="reviews-heading">
    <div class="flex flex-wrap items-baseline justify-between gap-3">
        <h2 id="reviews-heading" class="text-xl font-semibold tracking-tight text-gray-900">Customer reviews</h2>
        @if ($rating['count'] > 0)
            <p class="text-sm text-gray-700">
                <span class="text-amber-500" aria-hidden="true">{{ $stars($rating['average']) }}</span>
                <span class="font-medium">{{ number_format($rating['average'], 1) }} out of 5</span>
                · {{ $rating['count'] }} {{ \Illuminate\Support\Str::plural('review', $rating['count']) }}
            </p>
        @endif
    </div>

    <div class="mt-6 grid gap-10 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @forelse ($reviewItems as $review)
                <article class="border-b border-gray-100 py-5 first:pt-0">
                    <p class="text-amber-500" aria-label="{{ $review['rating'] }} out of 5 stars">{{ $stars($review['rating']) }}</p>
                    @if ($review['title'])
                        <h3 class="mt-1 text-sm font-semibold text-gray-900">{{ $review['title'] }}</h3>
                    @endif
                    @if ($review['body'])
                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $review['body'] }}</p>
                    @endif
                    <p class="mt-2 text-xs text-gray-500">
                        {{ $review['author'] }} · {{ \Illuminate\Support\Carbon::parse($review['created_at'])->timezone($tz)->format('d M Y') }}
                        @if ($review['verified_purchase']) · <span class="text-green-700">Verified purchase</span>@endif
                    </p>
                </article>
            @empty
                <p class="text-sm text-gray-600">No reviews yet.</p>
            @endforelse

            @if ($reviews->hasPages())
                <div class="mt-6">{{ $reviews->links() }}</div>
            @endif
        </div>

        <div>
            @if (! auth('customer')->check())
                <p class="text-sm text-gray-600">
                    Bought this product? <a href="{{ route('shop.login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Sign in</a> to write a review.
                </p>
            @elseif ($ownReview)
                <div class="rounded-lg bg-gray-50 p-4 text-sm">
                    <p class="font-medium text-gray-900">Your review: {{ $ownReview['status_label'] }}</p>
                    <p class="mt-1 text-amber-500" aria-label="{{ $ownReview['rating'] }} out of 5 stars">{{ $stars($ownReview['rating']) }}</p>
                    @if ($ownReview['status'] === 'pending')
                        <p class="mt-1 text-gray-600">It will appear here once it is approved.</p>
                    @elseif ($ownReview['status'] === 'rejected')
                        <p class="mt-1 text-gray-600">Your review was not published. Please contact us if you have a question about it.</p>
                    @endif
                </div>
            @elseif ($reviewEligibility === \App\Modules\Review\Services\ReviewService::CAN_REVIEW)
                <form method="POST" action="{{ route('shop.products.reviews.store', $product['slug']) }}" class="space-y-4">
                    @csrf
                    <h3 class="text-sm font-semibold text-gray-900">Write a review</h3>
                    <fieldset>
                        <legend class="text-sm font-medium text-gray-700">Your rating</legend>
                        <div class="mt-1 flex gap-3">
                            @for ($i = 1; $i <= 5; $i++)
                                <label class="flex items-center gap-1 text-sm">
                                    <input type="radio" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i) required class="text-indigo-600">
                                    {{ $i }}<span aria-hidden="true" class="text-amber-500">★</span>
                                </label>
                            @endfor
                        </div>
                        @error('rating')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div>
                        <label for="review-title" class="block text-sm font-medium text-gray-700">Title (optional)</label>
                        <input id="review-title" name="title" type="text" maxlength="120" value="{{ old('title') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="review-body" class="block text-sm font-medium text-gray-700">Review (optional)</label>
                        <textarea id="review-body" name="body" rows="4" maxlength="2000" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
                        @error('body')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <p class="text-xs text-gray-500">Reviews are checked before they are published.</p>
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Submit review</button>
                </form>
            @else
                <p class="text-sm text-gray-600">You can review this product once you have received it.</p>
            @endif
        </div>
    </div>
</section>
