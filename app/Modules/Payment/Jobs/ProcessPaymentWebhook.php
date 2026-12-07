<?php

declare(strict_types=1);

namespace App\Modules\Payment\Jobs;

use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Services\PaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Processes one webhook ledger entry. Retried with back-off; processing is idempotent.
 */
class ProcessPaymentWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 300, 900, 1800, 3600];

    public function __construct(public int $ledgerId)
    {
        $this->afterCommit();
    }

    public function handle(PaymentService $payments): void
    {
        $ledger = PaymentWebhookEvent::query()->find($this->ledgerId);

        if ($ledger === null) {
            return;
        }

        try {
            $payments->processWebhook($ledger);
        } catch (Throwable $e) {
            $ledger->update(['error' => Str::limit($e->getMessage(), 250)]);

            throw $e;
        }
    }
}
