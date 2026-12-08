<?php

namespace Tests\Feature\Review;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Review\Enums\ReviewStatus;
use App\Modules\Review\Models\ProductReview;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 6.7: product reviews (decision D11). Only shoppers with a delivered order may
 * review, once per product; reviews are shown and counted only after staff approval.
 */
class ProductReviewTest extends TestCase
{
    use PlacesOrders;
    use RefreshDatabase;
    use SeedsRolesAndPermissions;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStore();
        Notification::fake();
        $this->product = $this->variant->product;
    }

    private function deliver(): void
    {
        $this->placeOrder()->forceFill(['status' => OrderStatus::Delivered])->save();
    }

    private function productPage(): string
    {
        return '/products/'.$this->product->slug;
    }

    private function approvedReview(int $rating, array $attributes = []): ProductReview
    {
        return ProductReview::factory()->approved()->create([
            'product_id' => $this->product->id,
            'rating' => $rating,
            ...$attributes,
        ]);
    }

    // Storefront website

    public function test_a_shopper_without_a_delivered_order_cannot_review(): void
    {
        $this->placeOrder(); // placed, not delivered

        $this->actingAs($this->shopper, 'customer')->get($this->productPage())
            ->assertOk()->assertSee('You can review this product once you have received it.')
            ->assertDontSee('Submit review');

        $this->actingAs($this->shopper, 'customer')->from($this->productPage())
            ->post($this->productPage().'/reviews', ['rating' => 5])
            ->assertRedirect($this->productPage())
            ->assertSessionHas('error', 'You can review a product once you have received it.');

        $this->assertSame(0, ProductReview::query()->count());
    }

    public function test_a_shopper_reviews_a_delivered_product_once_and_it_waits_for_approval(): void
    {
        $this->deliver();

        $this->actingAs($this->shopper, 'customer')->get($this->productPage())->assertSee('Submit review');

        $this->actingAs($this->shopper, 'customer')
            ->post($this->productPage().'/reviews', ['rating' => 4, 'title' => '  Lovely  ', 'body' => 'Good quality.'])
            ->assertRedirect($this->productPage().'#reviews')
            ->assertSessionHas('success');

        $review = ProductReview::query()->sole();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertSame('Lovely', $review->title);
        $this->assertNotNull($review->order_item_id);

        // Not public yet; the shopper sees their own status instead of the form.
        $this->actingAs($this->shopper, 'customer')->get($this->productPage())
            ->assertSee('Your review: Awaiting approval')->assertDontSee('Submit review')
            ->assertSee('No reviews yet.');
        $this->get('/api/v1/products/'.$this->product->slug.'/reviews')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($this->shopper, 'customer')->from($this->productPage())
            ->post($this->productPage().'/reviews', ['rating' => 1])
            ->assertSessionHas('error', 'You have already reviewed this product.');
        $this->assertSame(1, ProductReview::query()->count());
    }

    public function test_the_rating_is_validated(): void
    {
        $this->deliver();

        $this->actingAs($this->shopper, 'customer')->from($this->productPage())
            ->post($this->productPage().'/reviews', ['rating' => 6, 'title' => str_repeat('x', 121)])
            ->assertSessionHasErrors(['rating', 'title']);
    }

    public function test_guests_are_asked_to_sign_in(): void
    {
        $this->get($this->productPage())->assertOk()->assertSee('to write a review');
        $this->post($this->productPage().'/reviews', ['rating' => 5])->assertRedirect('/login');
    }

    public function test_only_approved_reviews_are_shown_and_counted(): void
    {
        $this->approvedReview(5, ['title' => 'Excellent']);
        $this->approvedReview(4, ['title' => 'Pretty good']);
        ProductReview::factory()->create(['product_id' => $this->product->id, 'rating' => 1, 'title' => 'Pending one']);
        ProductReview::factory()->rejected()->create(['product_id' => $this->product->id, 'rating' => 1, 'title' => 'Rejected one']);

        $page = $this->get($this->productPage())->assertOk()
            ->assertSee('Excellent')->assertSee('Pretty good')
            ->assertDontSee('Pending one')->assertDontSee('Rejected one')
            ->assertSee('4.5 out of 5')->assertSee('2 reviews');

        // Structured data for search engines.
        $this->assertStringContainsString('"aggregateRating":{"@type":"AggregateRating","ratingValue":4.5,"reviewCount":2', $page->getContent());

        $this->getJson('/api/v1/products?per_page=10')->assertOk()
            ->assertJsonPath('data.0.rating.average', 4.5)
            ->assertJsonPath('data.0.rating.count', 2);

        $this->get('/products')->assertSee('4.5 (2)');
    }

    public function test_a_product_without_reviews_has_no_aggregate_rating(): void
    {
        $page = $this->get($this->productPage())->assertOk()->assertSee('No reviews yet.');

        $this->assertStringNotContainsString('aggregateRating', $page->getContent());
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.rating', ['average' => null, 'count' => 0]);
    }

    public function test_reviewer_names_are_shortened(): void
    {
        $shopper = ShopperAccount::factory()->create(['name' => 'Asha Ramesh Patel']);
        $this->approvedReview(5, ['shopper_account_id' => $shopper->id]);

        $this->get($this->productPage())->assertSee('Asha P.')->assertDontSee('Asha Ramesh Patel');
        $this->getJson('/api/v1/products/'.$this->product->slug.'/reviews')
            ->assertJsonPath('data.0.author', 'Asha P.')
            ->assertJsonMissingPath('data.0.status');
    }

    // Customer API

    public function test_the_api_reports_eligibility_and_accepts_a_review(): void
    {
        $slug = $this->product->slug;

        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/products/{$slug}/reviews/mine")
            ->assertOk()->assertJsonPath('data.eligibility', 'not_delivered')->assertJsonPath('data.review', null);

        $this->actingAsShopperToken($this->shopper)->postJson("/api/v1/products/{$slug}/reviews", ['rating' => 5])
            ->assertUnprocessable()->assertJsonPath('success', false);

        $this->deliver();

        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/products/{$slug}/reviews/mine")
            ->assertJsonPath('data.eligibility', 'can_review');

        $this->actingAsShopperToken($this->shopper)->postJson("/api/v1/products/{$slug}/reviews", ['rating' => 5, 'body' => 'Great'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.rating', 5);

        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/products/{$slug}/reviews/mine")
            ->assertJsonPath('data.eligibility', 'already_reviewed')
            ->assertJsonPath('data.review.status', 'pending');

        $this->actingAsShopperToken($this->shopper)->postJson("/api/v1/products/{$slug}/reviews", ['rating' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('rating');
    }

    public function test_the_api_needs_a_shopper_token_to_review_and_hides_unknown_products(): void
    {
        $slug = $this->product->slug;

        $this->getJson("/api/v1/products/{$slug}/reviews/mine")->assertUnauthorized();
        $this->postJson("/api/v1/products/{$slug}/reviews", ['rating' => 5])->assertUnauthorized();
        $this->getJson('/api/v1/products/no-such-product/reviews')->assertNotFound();

        $this->product->update(['status' => 'draft']);
        $this->getJson("/api/v1/products/{$slug}/reviews")->assertNotFound();
    }

    // Admin moderation

    public function test_marketing_approves_and_rejects_reviews(): void
    {
        $marketing = $this->withRole('marketing');
        $pending = ProductReview::factory()->create(['product_id' => $this->product->id, 'title' => 'Needs a look']);
        $other = ProductReview::factory()->create(['product_id' => $this->product->id, 'title' => 'Spam text']);

        $this->actingAs($marketing)->get('/admin/reviews')
            ->assertOk()->assertSee('Needs a look')->assertSee('Spam text')->assertSee('Approve');

        $this->actingAs($marketing)->from('/admin/reviews')
            ->post("/admin/reviews/{$pending->uuid}/approve")
            ->assertRedirect('/admin/reviews')->assertSessionHas('success');
        $this->actingAs($marketing)->post("/admin/reviews/{$other->uuid}/reject", ['note' => 'Advertising'])
            ->assertSessionHas('success');

        $pending->refresh();
        $this->assertSame(ReviewStatus::Approved, $pending->status);
        $this->assertSame($marketing->id, $pending->moderated_by);
        $this->assertNotNull($pending->moderated_at);
        $this->assertSame('Advertising', $other->fresh()->moderation_note);
        $this->assertSame(ReviewStatus::Rejected, $other->fresh()->status);

        // The pending tab is now empty; the approved one shows the review.
        $this->actingAs($marketing)->get('/admin/reviews')->assertSee('No reviews here');
        $this->actingAs($marketing)->get('/admin/reviews?status=approved')->assertSee('Needs a look')->assertDontSee('Spam text');
        $this->get($this->productPage())->assertSee('Needs a look')->assertDontSee('Spam text');
    }

    public function test_support_can_read_reviews_but_not_moderate(): void
    {
        $support = $this->withRole('support');
        $review = ProductReview::factory()->create(['product_id' => $this->product->id, 'title' => 'Late delivery']);

        $this->actingAs($support)->get('/admin/reviews')->assertOk()->assertSee('Late delivery')->assertDontSee('>Approve<', false);
        $this->actingAs($support)->post("/admin/reviews/{$review->uuid}/approve")->assertForbidden();
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    public function test_staff_without_review_permissions_and_guests_are_kept_out(): void
    {
        $review = ProductReview::factory()->create(['product_id' => $this->product->id]);

        $this->actingAs($this->withRole('inventory-manager'))->get('/admin/reviews')->assertForbidden();
        $this->actingAs($this->withRole('inventory-manager'))->post("/admin/reviews/{$review->uuid}/reject")->assertForbidden();

        auth('web')->logout();
        $this->get('/admin/reviews')->assertRedirect('/admin/login');

        // A signed-in shopper is not staff.
        $this->actingAs($this->shopper, 'customer')->get('/admin/reviews')->assertRedirect('/admin/login');
    }

    public function test_the_admin_menu_shows_reviews_only_with_the_permission(): void
    {
        $this->actingAs($this->withRole('marketing'))->get('/admin/dashboard')->assertSee(route('reviews.index'));
        $this->actingAs($this->withRole('inventory-manager'))->get('/admin/dashboard')->assertDontSee(route('reviews.index'));
    }

    public function test_the_review_migration_only_adds_permissions(): void
    {
        $this->seedRoles();
        Permission::query()->where('name', 'like', 'reviews.%')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findByName('marketing', 'web')->givePermissionTo('orders.view');

        $migration = require database_path('migrations/2026_12_08_600002_grant_review_permissions.php');
        $migration->up();

        $marketing = Role::findByName('marketing', 'web');
        $this->assertTrue($marketing->hasPermissionTo('reviews.moderate'));
        $this->assertTrue($marketing->hasPermissionTo('orders.view'), 'an added permission was removed');
        $this->assertTrue(Role::findByName('support', 'web')->hasPermissionTo('reviews.view'));
        $this->assertFalse(Role::findByName('support', 'web')->hasPermissionTo('reviews.moderate'));
        $this->assertSame(RolePermissionSeeder::REVIEW_ROLE_PERMISSIONS['support'], ['reviews.view']);
    }
}
