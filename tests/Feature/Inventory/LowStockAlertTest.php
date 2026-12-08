<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Notifications\LowStockNotification;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 3 task 3.4: low-stock alerts to the people who can restock.
 */
class LowStockAlertTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private StockService $stock;

    private ProductVariant $variant;

    private User $inventoryManager;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->stock = app(StockService::class);
        $this->inventoryManager = $this->inventoryManager();
        $this->variant = Product::factory()->withVariant(['sku' => 'MUG-01'])->create(['name' => 'Coffee mug'])->variants()->sole();

        // Store default threshold 5; start with 10 in stock.
        $this->stock->adjust($this->variant, 10, AdjustmentReason::Received);
    }

    public function test_falling_to_the_threshold_alerts_users_who_can_adjust_stock(): void
    {
        $admin = $this->admin();
        $productManager = $this->productManager();
        $inactive = $this->inventoryManager();
        $inactive->forceFill(['is_active' => false])->save();

        $this->stock->adjust($this->variant, -5, AdjustmentReason::Damaged);

        Notification::assertSentTo($this->inventoryManager, LowStockNotification::class, function (LowStockNotification $notification) {
            $data = $notification->toArray($this->inventoryManager);

            return $data['type'] === 'low_stock'
                && $data['title'] === 'Low stock'
                && $data['sku'] === 'MUG-01'
                && $data['available'] === 5
                && $data['threshold'] === 5
                && str_contains($data['message'], 'Coffee mug');
        });
        Notification::assertSentTo($admin, LowStockNotification::class);
        Notification::assertNotSentTo($productManager, LowStockNotification::class);
        Notification::assertNotSentTo($inactive, LowStockNotification::class);
    }

    public function test_no_alert_while_stock_stays_above_the_threshold(): void
    {
        $this->stock->adjust($this->variant, -4, AdjustmentReason::Damaged);

        Notification::assertNothingSent();
    }

    public function test_one_alert_per_crossing_not_per_change(): void
    {
        $this->stock->adjust($this->variant, -6, AdjustmentReason::Damaged);
        $this->stock->adjust($this->variant, -1, AdjustmentReason::Damaged);
        $this->stock->adjust($this->variant, -1, AdjustmentReason::Damaged);

        Notification::assertSentToTimes($this->inventoryManager, LowStockNotification::class, 1);

        // Restocked above the threshold, then low again: a new alert.
        $this->stock->adjust($this->variant, 20, AdjustmentReason::Received);
        $this->stock->adjust($this->variant, -20, AdjustmentReason::Lost);

        Notification::assertSentToTimes($this->inventoryManager, LowStockNotification::class, 2);
    }

    public function test_running_out_sends_an_out_of_stock_alert(): void
    {
        $this->stock->recordCount($this->variant, 0);

        Notification::assertSentTo($this->inventoryManager, LowStockNotification::class, function (LowStockNotification $notification) {
            $data = $notification->toArray($this->inventoryManager);

            return $data['title'] === 'Out of stock' && $data['available'] === 0;
        });
    }

    public function test_a_variant_threshold_overrides_the_store_default(): void
    {
        $this->stock->setThreshold($this->variant, 2);

        $this->stock->adjust($this->variant, -5, AdjustmentReason::Damaged);
        Notification::assertNothingSent();

        $this->stock->adjust($this->variant, -3, AdjustmentReason::Damaged);
        Notification::assertSentTo($this->inventoryManager, LowStockNotification::class);
    }

    public function test_no_alert_when_the_change_is_rolled_back(): void
    {
        try {
            DB::transaction(function () {
                $this->stock->adjust($this->variant, -8, AdjustmentReason::Damaged);

                throw new RuntimeException('Something later in the same request failed.');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(10, $this->stock->find($this->variant)->on_hand);
        Notification::assertNothingSent();
    }

    public function test_mail_is_skipped_when_email_notifications_are_off(): void
    {
        $notification = new LowStockNotification([
            'variant_id' => $this->variant->id, 'variant_uuid' => $this->variant->uuid, 'sku' => 'MUG-01',
            'product_name' => 'Coffee mug', 'variant_label' => 'Default', 'warehouse' => 'Main warehouse',
            'available' => 1, 'threshold' => 5,
        ]);

        $this->assertSame(['database', 'mail'], $notification->via($this->inventoryManager));

        app(SettingsService::class)->update(['notifications.email_enabled' => false]);

        $this->assertSame(['database'], $notification->via($this->inventoryManager));
        $this->assertStringContainsString('/admin/inventory/variants/'.$this->variant->id, $notification->toMail($this->inventoryManager)->actionUrl);
    }
}
