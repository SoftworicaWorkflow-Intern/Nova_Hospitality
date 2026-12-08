<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class BookingPriceCalculator
{
    public function totalForStay(string $price, Carbon $checkIn, Carbon $checkOut): int
    {
        preg_match('/(\d+)/', preg_replace('/[,\s]/', '', $price), $matches);

        return $this->totalAtNightlyRate(isset($matches[1]) ? (int) $matches[1] : 0, $checkIn, $checkOut);
    }

    public function totalAtNightlyRate(int $nightlyRate, Carbon $checkIn, Carbon $checkOut): int
    {
        return (int) $checkIn->diffInDays($checkOut) * $nightlyRate;
    }
}
