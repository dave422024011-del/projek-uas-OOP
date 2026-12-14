<?php
namespace App\Services;

use App\Exceptions\AppException;
use DateTimeImmutable;

/**
 * Class PricingService
 *
 * Menghitung total biaya menginap dengan memanggil strategi RoomRate
 * (WeekdayRate / WeekendRate) untuk setiap malam secara polimorfik.
 * Menerapkan: Polymorphism, Encapsulation, Exception Handling.
 */
class PricingService
{
    /** Pajak (PPN 11%) sesuai komentar kolom `tax` di database */
    public const TAX_RATE = 0.11;

    /**
     * Menghitung biaya menginap.
     *
     * @return array{nights:int, weekday_nights:int, weekend_nights:int, base_price:float,
     *               weekday_total:float, weekend_total:float, subtotal:float,
     *               tax:float, total:float, tax_rate:float}
     * @throws AppException Jika rentang tanggal tidak valid
     */
    public function calculateStay(float $basePrice, string $checkIn, string $checkOut): array
    {
        $weekdayNights = 0;
        $weekendNights = 0;
        $weekdayTotal  = 0.0;
        $weekendTotal  = 0.0;

        foreach ($this->nights($checkIn, $checkOut) as $night) {
            $rate  = RoomRate::forNight($night);          // Polymorphism
            $price = $rate->calculate($basePrice);        // method di-override per class

            if ($rate instanceof WeekendRate) {
                $weekendNights++;
                $weekendTotal += $price;
            } else {
                $weekdayNights++;
                $weekdayTotal += $price;
            }
        }

        $subtotal = round($weekdayTotal + $weekendTotal, 2);
        $tax      = round($subtotal * self::TAX_RATE, 2);

        return [
            'nights'         => $weekdayNights + $weekendNights,
            'weekday_nights' => $weekdayNights,
            'weekend_nights' => $weekendNights,
            'base_price'     => $basePrice,
            'weekday_total'  => round($weekdayTotal, 2),
            'weekend_total'  => round($weekendTotal, 2),
            'subtotal'       => $subtotal,
            'tax'            => $tax,
            'total'          => round($subtotal + $tax, 2),
            'tax_rate'       => self::TAX_RATE,
        ];
    }

    /**
     * Menguraikan subtotal reservasi yang SUDAH tersimpan menjadi rincian
     * weekday/weekend (dipakai di halaman detail & invoice). Harga dasar
     * diturunkan dari subtotal tersimpan sehingga rincian tetap konsisten
     * walaupun harga tipe kamar diubah setelah reservasi dibuat.
     */
    public function explainStay(string $checkIn, string $checkOut, float $storedSubtotal): array
    {
        $weekday = 0;
        $weekend = 0;
        foreach ($this->nights($checkIn, $checkOut) as $night) {
            RoomRate::forNight($night) instanceof WeekendRate ? $weekend++ : $weekday++;
        }

        $weight = $weekday * (new WeekdayRate())->getMultiplier()
                + $weekend * (new WeekendRate())->getMultiplier();
        $base   = $weight > 0 ? round($storedSubtotal / $weight, 2) : 0.0;

        $weekdayTotal = round($weekday * (new WeekdayRate())->calculate($base), 2);

        return [
            'weekday_nights' => $weekday,
            'weekend_nights' => $weekend,
            'weekday_rate'   => (new WeekdayRate())->calculate($base),
            'weekend_rate'   => (new WeekendRate())->calculate($base),
            'weekday_total'  => $weekdayTotal,
            'weekend_total'  => round($storedSubtotal - $weekdayTotal, 2),
        ];
    }

    /**
     * Daftar tanggal malam menginap (check-in s/d malam sebelum check-out).
     *
     * @return DateTimeImmutable[]
     * @throws AppException
     */
    private function nights(string $checkIn, string $checkOut): array
    {
        try {
            $in  = new DateTimeImmutable($checkIn);
            $out = new DateTimeImmutable($checkOut);
        } catch (\Exception $e) {
            throw new AppException('Format tanggal tidak valid.', 'reservation');
        }

        if ($out <= $in) {
            throw new AppException('Tanggal check-out harus setelah tanggal check-in.', 'reservation');
        }

        $nights = [];
        for ($d = $in; $d < $out; $d = $d->modify('+1 day')) {
            $nights[] = $d;
        }
        return $nights;
    }
}
