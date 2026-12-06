<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\LegacyBoxOfficeService;
use PHPUnit\Framework\TestCase;

final class LegacyBoxOfficeServiceTest extends TestCase
{
    private LegacyBoxOfficeService $service;

    protected function setUp(): void
    {
        $this->service = new LegacyBoxOfficeService();
    }

    public function testBadgeWithTagIsUppercased(): void
    {
        $badge = $this->service->formatBadge(['title' => 'Inception', 'tag' => 'imax']);

        $this->assertSame('[IMAX] Inception', $badge);
    }

    public function testBadgeWithNullTagDisplaysStandard(): void
    {
        $badge = $this->service->formatBadge(['title' => "Anatomie d'une chute", 'tag' => null]);

        $this->assertSame("[STANDARD] Anatomie d'une chute", $badge);
    }

    public function testBadgeWithEmptyTagDisplaysStandard(): void
    {
        $badge = $this->service->formatBadge(['title' => 'Parasite', 'tag' => '']);

        $this->assertSame('[STANDARD] Parasite', $badge);
    }

    public function testAverageIgnoresNullRatings(): void
    {
        $this->assertSame(4.5, $this->service->calculateAverageRating([5, null, 4]));
    }

    public function testAverageOfEmptyArrayIsZero(): void
    {
        $this->assertSame(0.0, $this->service->calculateAverageRating([]));
    }

    public function testAverageWithOnlyNullRatingsIsZero(): void
    {
        $this->assertSame(0.0, $this->service->calculateAverageRating([null, null]));
    }

    public function testAverageKeepsDecimals(): void
    {
        $this->assertSame(3.5, $this->service->calculateAverageRating([5, 2]));
    }

    public function testStandardAdultPaysFullPrice(): void
    {
        $this->assertSame(12.0, $this->service->calculateTicketPrice(12.0, 30, false));
    }

    public function testSeniorAtExactly65GetsDiscount(): void
    {
        $this->assertSame(9.0, $this->service->calculateTicketPrice(12.0, 65, false));
    }

    public function testAdultAt64PaysFullPrice(): void
    {
        $this->assertSame(12.0, $this->service->calculateTicketPrice(12.0, 64, false));
    }

    public function testJuniorAt17GetsDiscount(): void
    {
        $this->assertSame(9.0, $this->service->calculateTicketPrice(12.0, 17, false));
    }

    public function testAdultAt18PaysFullPrice(): void
    {
        $this->assertSame(12.0, $this->service->calculateTicketPrice(12.0, 18, false));
    }

    public function testAdultMemberGetsMemberDiscountOnly(): void
    {
        $this->assertSame(9.6, $this->service->calculateTicketPrice(12.0, 30, true));
    }

    public function testJuniorMemberCumulatesBothDiscounts(): void
    {
        $this->assertSame(7.2, $this->service->calculateTicketPrice(12.0, 16, true));
    }

    public function testSeniorMemberCumulatesBothDiscounts(): void
    {
        $this->assertSame(7.2, $this->service->calculateTicketPrice(12.0, 70, true));
    }
}
