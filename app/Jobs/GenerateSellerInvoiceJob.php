<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\SellerInvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateSellerInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public int $orderId,
        public bool $sendEmail = true
    ) {}

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (!$order) {
            return;
        }

        $invoice = SellerInvoiceService::issueForOrder($order);

        if ($this->sendEmail && !empty($invoice->buyer_email)) {
            SellerInvoiceService::emailToBuyer($invoice);
        }
    }
}
