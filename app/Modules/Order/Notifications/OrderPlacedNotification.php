<?php

declare(strict_types=1);

namespace App\Modules\Order\Notifications;

use App\Modules\Order\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Order confirmation to the shopper: sent when a cash on delivery order is placed, or when
 * an online payment is captured. Holds only the order id; the order is read when sent.
 */
class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = Order::query()->with('items')->findOrFail($this->orderId);

        $mail = (new MailMessage)
            ->subject("Order {$order->number} confirmed")
            ->greeting("Thank you, {$notifiable->name}!")
            ->line("We have received your order {$order->number}.");

        foreach ($order->items as $item) {
            $label = $item->variant_label && $item->variant_label !== 'Default' ? " ({$item->variant_label})" : '';
            $mail->line("{$item->quantity} × {$item->product_name}{$label} — ₹".number_format((float) $item->line_total, 2));
        }

        return $mail
            ->line('Total: ₹'.number_format((float) $order->grand_total, 2).($order->isCashOnDelivery() ? ', to be paid on delivery.' : ', paid.'))
            ->line('We will let you know when it ships.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $order = Order::query()->find($this->orderId);

        return [
            'type' => 'order_placed',
            'order_id' => $order?->uuid,
            'number' => $order?->number,
            'grand_total' => $order?->grand_total,
        ];
    }
}
