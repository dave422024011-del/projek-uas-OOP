<?php
namespace App\Services;

use DateTimeInterface;

/**
 * Class WeekdayRate
 *
 * Tarif malam biasa (Minggu - Kamis): harga dasar tanpa tambahan.
 * Menerapkan: Inheritance, Polymorphism (override calculate & appliesTo).
 */
class WeekdayRate extends RoomRate
{
    public function __construct()
    {
        parent::__construct('Weekday (Min-Kam)', 1.00);
    }

    public function appliesTo(DateTimeInterface $night): bool
    {
        // Malam Jumat (5) dan Sabtu (6) termasuk weekend
        return !in_array((int) $night->format('N'), [5, 6], true);
    }

    public function calculate(float $basePrice): float
    {
        return round($basePrice * $this->multiplier, 2);
    }
}
