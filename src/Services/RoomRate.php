<?php
namespace App\Services;

use DateTimeInterface;

/**
 * Abstract Class RoomRate
 *
 * Strategi tarif kamar per malam. Setiap jenis tarif (weekday / weekend)
 * mengimplementasikan calculate() dan appliesTo() dengan caranya sendiri.
 * Menerapkan: Abstraction (abstract class + abstract method),
 *             Inheritance (WeekdayRate & WeekendRate extends RoomRate),
 *             Polymorphism (method overriding calculate()),
 *             Encapsulation (protected property + getter).
 */
abstract class RoomRate
{
    /** @var string Nama tarif untuk ditampilkan */
    protected string $label;

    /** @var float Pengali terhadap harga dasar tipe kamar */
    protected float $multiplier;

    /**
     * Constructor.
     *
     * @param string $label      Nama tarif
     * @param float  $multiplier Pengali harga dasar
     */
    public function __construct(string $label, float $multiplier)
    {
        $this->label      = $label;
        $this->multiplier = $multiplier;
    }

    /**
     * Apakah tarif ini berlaku untuk malam (tanggal menginap) tertentu?
     */
    abstract public function appliesTo(DateTimeInterface $night): bool;

    /**
     * Menghitung harga satu malam berdasarkan harga dasar tipe kamar.
     * Di-override oleh child class (Polymorphism).
     */
    abstract public function calculate(float $basePrice): float;

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getMultiplier(): float
    {
        return $this->multiplier;
    }

    /**
     * Static factory: memilih strategi tarif yang sesuai untuk sebuah malam.
     * Pemanggil tidak perlu tahu class konkretnya (Polymorphism).
     */
    public static function forNight(DateTimeInterface $night): self
    {
        $weekend = new WeekendRate();
        return $weekend->appliesTo($night) ? $weekend : new WeekdayRate();
    }
}
