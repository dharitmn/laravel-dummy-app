<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Requests;

use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff status change, shared by the admin screen and the staff API. Cancelling needs
 * orders.cancel; marking an online-paid order returned also refunds it, so it needs
 * refunds.create too.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order $order */
        $order = $this->route('order');
        $to = OrderStatus::tryFrom((string) $this->input('status'));

        if (! $this->user()->can($to === OrderStatus::Cancelled ? 'cancel' : 'update', $order)) {
            return false;
        }

        if ($to === OrderStatus::Returned && $order->payments()->where('gateway', '!=', 'cod')->exists()) {
            return $this->user()->can('refund', $order);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)->except([OrderStatus::PendingPayment, OrderStatus::PaymentFailed])],
            'note' => ['nullable', 'string', 'max:255'],
            'carrier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:https', 'max:255'],
        ];
    }

    public function status(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }

    /**
     * @return array{carrier?: ?string, tracking_number?: ?string, tracking_url?: ?string}
     */
    public function shipment(): array
    {
        return $this->safe()->only(['carrier', 'tracking_number', 'tracking_url']);
    }
}
