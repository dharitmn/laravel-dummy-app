<?php

declare(strict_types=1);

namespace App\Modules\Order\Notifications;

use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the shopper their order was shipped, delivered, cancelled or returned. Holds only
 * the order id and the status it reports.
 */
class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Statuses the shopper is told about. */
    public const STATUSES = [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned];

    public function __construct(public int $orderId, public string $status)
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
        $order = Order::query()->with('shipment')->findOrFail($this->orderId);
        $status = OrderStatus::from($this->status);

        $mail = (new MailMessage)
            ->subject("Order {$order->number}: {$status->label()}")
            ->greeting("Hello {$notifiable->name},");

        return match ($status) {
            OrderStatus::Shipped => $mail->line("Your order {$order->number} is on its way.")
                ->when($order->shipment?->tracking_number, fn (MailMessage $m) => $m->line(trim("Tracking: {$order->shipment->carrier} {$order->shipment->tracking_number}")))
                ->when($order->shipment?->tracking_url, fn (MailMessage $m) => $m->action('Track your parcel', $order->shipment->tracking_url)),
            OrderStatus::Delivered => $mail->line("Your order {$order->number} was delivered. Thank you for shopping with us."),
            OrderStatus::Cancelled => $mail->line("Your order {$order->number} was cancelled.")
                ->when((float) $order->refunded_total > 0, fn (MailMessage $m) => $m->line('A refund of ₹'.number_format((float) $order->refunded_total, 2).' was started to your original payment method.')),
            default => $mail->line("We have received the return of your order {$order->number}.")
                ->when((float) $order->refunded_total > 0, fn (MailMessage $m) => $m->line('A refund of ₹'.number_format((float) $order->refunded_total, 2).' was started to your original payment method.')),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $order = Order::query()->find($this->orderId);

        return [
            'type' => 'order_status',
            'order_id' => $order?->uuid,
            'number' => $order?->number,
            'status' => $this->status,
        ];
    }
}
