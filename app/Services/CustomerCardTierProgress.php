<?php

namespace App\Services;

use App\Models\CustomerCard\CustomerCard;
use Illuminate\Support\Collection;

class CustomerCardTierProgress
{
    public function nextTier(?CustomerCard $currentTier, Collection $tiers): ?CustomerCard
    {
        $currentThreshold = (float) ($currentTier?->rules['tier_points'] ?? 0);

        return $tiers->filter(fn ($tier) => isset($tier->rules['tier_points'])
                && (float) $tier->rules['tier_points'] > $currentThreshold)
            ->sortBy(fn ($tier) => (float) $tier->rules['tier_points'])
            ->first();
    }

    public function pointsToNextTier(?CustomerCard $currentTier, float $balance, Collection $tiers): ?float
    {
        $nextTier = $this->nextTier($currentTier, $tiers);

        return $nextTier
            ? max(0, (float) $nextTier->rules['tier_points'] - $balance)
            : null;
    }
}