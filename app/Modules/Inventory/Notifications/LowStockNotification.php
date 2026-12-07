<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Notifications;

use App\Modules\Settings\Services\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent by StockService when a variant's available stock falls to its low-stock threshold
 * or below. Carries plain values (not models), so a queued alert still renders if the
 * variant is deleted before the queue runs.
 */
class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{variant_id: int, variant_uuid: string, sku: string, product_name: ?string,
     *               variant_label: string, warehouse: string, available: int, threshold: int}  $stock
     */
    public function __construct(public array $stock)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $mail = (bool) app(SettingsService::class)->get('notifications.email_enabled', true);

        return $mail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title().': '.$this->stock['sku'])
            ->line($this->message())
            ->action('View stock', route('inventory.variants.show', $this->stock['variant_id']))
            ->line("Warehouse: {$this->stock['warehouse']}. Alert threshold: {$this->stock['threshold']}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => $this->title(),
            'message' => $this->message(),
            ...$this->stock,
        ];
    }

    protected function title(): string
    {
        return $this->stock['available'] <= 0 ? 'Out of stock' : 'Low stock';
    }

    protected function message(): string
    {
        $name = trim(($this->stock['product_name'] ?? '').' ('.$this->stock['variant_label'].')');
        $units = $this->stock['available'] === 1 ? 'unit' : 'units';

        return $this->stock['available'] <= 0
            ? "{$name}, SKU {$this->stock['sku']}, is out of stock."
            : "{$name}, SKU {$this->stock['sku']}, has {$this->stock['available']} {$units} available.";
    }
}
