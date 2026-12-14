<?php
namespace App\Services;

use DateTimeInterface;

/**
 * Class WeekendRate
 *
 * Tarif malam weekend (Jumat & Sabtu malam): harga dasar + 25%.
 * Menerapkan: Inheritance, Polymorphism (override calculate & appliesTo).
 */
class WeekendRate extends RoomRate
{
    public function __construct()
    {
        parent::__construct('Weekend (Jum-Sab)', 1.25);
    }

    public function appliesTo(DateTimeInterface $night): bool
    {
        return in_array((int) $night->format('N'), [5, 6], true);
    }

    public function calculate(float $basePrice): float
    {
        return round($basePrice * $this->multiplier, 2);
    }
}
