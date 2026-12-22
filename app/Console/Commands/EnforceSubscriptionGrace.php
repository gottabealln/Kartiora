<?php

namespace App\Console\Commands;

use App\Services\SubscriptionGraceService;
use Illuminate\Console\Command;

class EnforceSubscriptionGrace extends Command
{
    protected $signature = 'subscriptions:enforce-grace';

    protected $description = 'Suspend seller and channel partner accounts whose subscription is past the 3-day grace period';

    public function handle(): int
    {
        $res = SubscriptionGraceService::enforceAll();
        $this->info(sprintf(
            'Subscription grace check complete (cutoff %s): %d seller(s) and %d channel partner(s) suspended.',
            $res['cutoff'],
            $res['vendors_suspended'],
            $res['resellers_suspended']
        ));
        return self::SUCCESS;
    }
}
