<?php

declare(strict_types=1);

namespace App\Service;

final class LegacyBoxOfficeService
{
    private const DEFAULT_TAG = 'STANDARD';
    private const AGE_JUNIOR_LIMIT = 18;
    private const AGE_SENIOR_LIMIT = 65;  
    private const AGE_DISCOUNT = 0.75;    
    private const MEMBER_DISCOUNT = 0.80; 

    public function formatBadge(array $entry): string
    {
        $tag = $entry['tag'] ?? null;

        if ($tag === null || trim($tag) === '') {
            $tag = self::DEFAULT_TAG;
        }

        return '[' . strtoupper($tag) . '] ' . $entry['title'];
    }

    /**
     * @param array<int, int|float|null> $ratings
     */
    public function calculateAverageRating(array $ratings): float
    {
        $validRatings = array_filter($ratings, static fn($rating) => $rating !== null);

        if ($validRatings === []) {
            return 0.0;
        }

        return round(array_sum($validRatings) / count($validRatings), 1);
    }

    public function calculateTicketPrice(float $basePrice, int $age, bool $isMember): float
    {
        $price = $basePrice;

        if ($age < self::AGE_JUNIOR_LIMIT || $age >= self::AGE_SENIOR_LIMIT) {
            $price *= self::AGE_DISCOUNT;
        }

        if ($isMember) {
            $price *= self::MEMBER_DISCOUNT;
        }

        return round($price, 2);
    }
}
