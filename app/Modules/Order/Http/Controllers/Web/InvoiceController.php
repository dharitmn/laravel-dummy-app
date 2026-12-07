<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The printable GST invoice: for staff from the order page, and through a short-lived
 * signed link for shoppers (the link comes from the shopper API).
 */
class InvoiceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected InvoiceService $invoices)
    {
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $invoice = $order->invoice ?? throw new NotFoundHttpException('This order has no invoice yet.');

        return $this->render($invoice);
    }

    public function signed(Invoice $invoice): View
    {
        return $this->render($invoice);
    }

    private function render(Invoice $invoice): View
    {
        return view('invoices.show', ['invoice' => $this->invoices->document($invoice)]);
    }
}
