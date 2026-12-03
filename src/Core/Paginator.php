<?php
namespace App\Core;

/**
 * Class Paginator
 * 
 * Menghitung logika pagination untuk tampilan tabel.
 * Menerapkan: Constructor, Encapsulation (private property + getter).
 */
class Paginator
{
    /** @var int Total seluruh data */
    private int $totalItems;

    /** @var int Jumlah data per halaman */
    private int $perPage;

    /** @var int Halaman aktif saat ini */
    private int $currentPage;

    /** @var int Total halaman */
    private int $totalPages;

    /** @var int Offset untuk query SQL LIMIT */
    private int $offset;

    /**
     * Constructor.
     * 
     * @param int $totalItems Jumlah total record dari database
     * @param int $perPage Data per halaman (default 10)
     * @param int $currentPage Halaman yang sedang aktif
     */
    public function __construct(int $totalItems, int $perPage = 10, int $currentPage = 1)
    {
        $this->totalItems  = max(0, $totalItems);
        $this->perPage     = max(1, $perPage);
        $this->totalPages  = (int) ceil($this->totalItems / $this->perPage);
        $this->currentPage = max(1, min($currentPage, $this->totalPages ?: 1));
        $this->offset      = ($this->currentPage - 1) * $this->perPage;
    }

    // === Getter (Encapsulation) ===

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    /**
     * Mengecek apakah ada halaman sebelumnya.
     */
    public function hasPreviousPage(): bool
    {
        return $this->currentPage > 1;
    }

    /**
     * Mengecek apakah ada halaman berikutnya.
     */
    public function hasNextPage(): bool
    {
        return $this->currentPage < $this->totalPages;
    }

    /**
     * Mendapatkan nomor halaman sebelumnya.
     */
    public function previousPage(): int
    {
        return max(1, $this->currentPage - 1);
    }

    /**
     * Mendapatkan nomor halaman berikutnya.
     */
    public function nextPage(): int
    {
        return min($this->totalPages, $this->currentPage + 1);
    }

    /**
     * Mendapatkan range halaman untuk ditampilkan (misal: 1 2 3 ... 10).
     * 
     * @param int $range Jumlah nomor halaman yang ditampilkan di kiri-kanan halaman aktif
     * @return array
     */
    public function getPageRange(int $range = 2): array
    {
        $start = max(1, $this->currentPage - $range);
        $end   = min($this->totalPages, $this->currentPage + $range);

        return range($start, $end);
    }
}
