<?php

namespace App\Services;

use App\Models\CustomerCard\CustomerCard;
use App\Models\CustomerCard\CustomerCardPointTransaction;
use App\Models\TempSale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CustomerCardPointLedger
{
    public function balance(int $customerCardId, int $customerId): float
    {
        return $this->availableLots($customerId, $customerCardId)->sum(
            fn ($lot) => max(0, (float) $lot->points - (float) $lot->usages_sum_points)
        );
    }

    public function customerBalance(int $customerId): float
    {
        return $this->availableLots($customerId)->sum(
            fn ($lot) => max(0, (float) $lot->points - (float) $lot->usages_sum_points)
        );
    }

    public function customerBalances(array $customerIds): Collection
    {
        $customerIds = collect($customerIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        $balances = $customerIds->mapWithKeys(fn ($id) => [$id => 0.0]);
        if ($customerIds->isEmpty()) {
            return $balances;
        }

        $lots = CustomerCardPointTransaction::query()
            ->whereIn('customer_id', $customerIds)
            ->where('type', 'earned')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
            ->get(['id', 'customer_id', 'points']);
        if ($lots->isEmpty()) {
            return $balances;
        }

        $usedPoints = CustomerCardPointTransaction::whereIn('source_transaction_id', $lots->pluck('id'))
            ->whereIn('type', ['redeemed', 'expired'])
            ->selectRaw('source_transaction_id, SUM(points) as used_points')
            ->groupBy('source_transaction_id')
            ->pluck('used_points', 'source_transaction_id');

        foreach ($lots->groupBy('customer_id') as $customerId => $customerLots) {
            $balances[$customerId] = $customerLots->sum(
                fn ($lot) => max(0, (float) $lot->points - (float) ($usedPoints[$lot->id] ?? 0))
            );
        }

        return $balances;
    }

    public function recordSale(TempSale $sale, float $pointsRedeemed = 0): void
    {
        if (!$sale->customer_card_id || !$sale->customer_id || !in_array($sale->sale_type, ['receipt', 'invoice'], true)) {
            return;
        }

        DB::transaction(function () use ($sale, $pointsRedeemed) {
            if ($pointsRedeemed > 0 && !CustomerCardPointTransaction::where('temp_sale_id', $sale->id)->where('type', 'redeemed')->exists()) {
                $this->redeemWithinTransaction($sale, $pointsRedeemed);
            }

            if (CustomerCardPointTransaction::where('temp_sale_id', $sale->id)->where('type', 'earned')->exists()) {
                return;
            }

            $card = CustomerCard::find($sale->customer_card_id);
            if (!$card) {
                return;
            }
            $points = $card->calculatePoints((float) $sale->final_total_gross);
            if ($points <= 0) {
                return;
            }
            $expiryMonths = (int) ($card->rules['point_expiry_months'] ?? 0);

            CustomerCardPointTransaction::create([
                'customer_card_id' => $card->id,
                'customer_id' => $sale->customer_id,
                'temp_sale_id' => $sale->id,
                'type' => 'earned',
                'points' => $points,
                'expires_at' => $expiryMonths > 0
                    ? Carbon::parse($sale->created_at)->addMonthsNoOverflow($expiryMonths)->toDateString()
                    : null,
            ]);
        });
    }

    private function redeemWithinTransaction(TempSale $sale, float $points): void
    {
        $remaining = $points;
        foreach ($this->availableLots($sale->customer_id, null, true) as $lot) {
            $lotBalance = max(0, (float) $lot->points - (float) $lot->usages_sum_points);
            if ($lotBalance <= 0) {
                continue;
            }
            $redeemed = min($remaining, $lotBalance);
            CustomerCardPointTransaction::create([
                'customer_card_id' => $sale->customer_card_id,
                'customer_id' => $sale->customer_id,
                'temp_sale_id' => $sale->id,
                'source_transaction_id' => $lot->id,
                'type' => 'redeemed',
                'points' => $redeemed,
            ]);
            $remaining = round($remaining - $redeemed, 2);
            if ($remaining <= 0) {
                return;
            }
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages(['loyalty' => 'A felhasználni kívánt pontmennyiség már nem áll rendelkezésre.']);
        }
    }

    private function availableLots(int $customerId, ?int $customerCardId = null, bool $lock = false)
    {
        $query = CustomerCardPointTransaction::query()
            ->where('customer_id', $customerId)
            ->when($customerCardId !== null, fn ($query) => $query->where('customer_card_id', $customerCardId))
            ->where('type', 'earned')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
            ->orderByRaw('expires_at IS NULL')
            ->orderBy('expires_at')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $lots = $query->get();
        if ($lots->isEmpty()) {
            return $lots;
        }
        $usedPoints = CustomerCardPointTransaction::whereIn('source_transaction_id', $lots->pluck('id'))
            ->whereIn('type', ['redeemed', 'expired'])
            ->selectRaw('source_transaction_id, SUM(points) as used_points')
            ->groupBy('source_transaction_id')
            ->pluck('used_points', 'source_transaction_id');

        return $lots->each(fn ($lot) => $lot->setAttribute('usages_sum_points', (float) ($usedPoints[$lot->id] ?? 0)));
    }
}