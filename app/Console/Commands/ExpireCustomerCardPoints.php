<?php

namespace App\Console\Commands;

use App\Models\CustomerCard\CustomerCardPointTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireCustomerCardPoints extends Command
{
    protected $signature = 'customercard:expire-points';

    protected $description = 'Lejáró ügyfélkártya-pontok naplózása';

    public function handle(): int
    {
        CustomerCardPointTransaction::where('type', 'earned')
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today())
            ->orderBy('id')
            ->chunkById(100, function ($lots) {
                foreach ($lots as $lot) {
                    DB::transaction(function () use ($lot) {
                        $lockedLot = CustomerCardPointTransaction::whereKey($lot->id)->lockForUpdate()->first();
                        if (!$lockedLot || CustomerCardPointTransaction::where('source_transaction_id', $lockedLot->id)->where('type', 'expired')->exists()) {
                            return;
                        }
                        $used = (float) CustomerCardPointTransaction::where('source_transaction_id', $lockedLot->id)
                            ->whereIn('type', ['redeemed', 'expired'])->sum('points');
                        $remaining = round((float) $lockedLot->points - $used, 2);
                        if ($remaining > 0) {
                            CustomerCardPointTransaction::create([
                                'customer_card_id' => $lockedLot->customer_card_id,
                                'customer_id' => $lockedLot->customer_id,
                                'source_transaction_id' => $lockedLot->id,
                                'type' => 'expired',
                                'points' => $remaining,
                            ]);
                        }
                    });
                }
            });

        return self::SUCCESS;
    }
}