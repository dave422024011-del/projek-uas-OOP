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

    /** @var array Query parameter yang dipertahankan (search/filter/sort) */
    private array $queryParams = [];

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

    /**
     * Menyimpan query parameter (search/filter/sort) agar ikut terbawa saat pindah halaman.
     */
    public function appends(array $params): self
    {
        foreach ($params as $key => $value) {
            if ($value === '' || $value === null) {
                unset($this->queryParams[$key]);
                continue;
            }
            $this->queryParams[$key] = $value;
        }
        return $this;
    }

    /**
     * Membangun URL untuk halaman tertentu dengan mempertahankan query parameter.
     */
    public function url(string $baseUrl, int $page): string
    {
        $params = array_merge($this->queryParams, ['page' => max(1, $page)]);
        $query  = http_build_query($params);
        return htmlspecialchars($baseUrl . ($query !== '' ? '?' . $query : ''), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Merender navigasi pagination Bootstrap 5.
     * Query parameter search/filter/sort otomatis dipertahankan.
     */
    public function render(string $baseUrl, string $ariaLabel = 'Pagination'): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $prevDisabled = !$this->hasPreviousPage() ? ' disabled' : '';
        $nextDisabled = !$this->hasNextPage() ? ' disabled' : '';

        $html  = '<nav aria-label="' . htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<ul class="pagination pagination-sm mb-0">';
        $html .= '<li class="page-item' . $prevDisabled . '">';
        $html .= '<a class="page-link" href="' . $this->url($baseUrl, $this->previousPage()) . '">&laquo;</a></li>';

        foreach ($this->getPageRange() as $p) {
            $active = $p === $this->currentPage ? ' active' : '';
            $html  .= '<li class="page-item' . $active . '">';
            $html  .= '<a class="page-link" href="' . $this->url($baseUrl, $p) . '">' . $p . '</a></li>';
        }

        $html .= '<li class="page-item' . $nextDisabled . '">';
        $html .= '<a class="page-link" href="' . $this->url($baseUrl, $this->nextPage()) . '">&raquo;</a></li>';
        $html .= '</ul></nav>';

        return $html;
    }

    /**
     * Ringkasan info "Halaman X dari Y".
     */
    public function infoText(): string
    {
        return 'Halaman ' . $this->currentPage . ' dari ' . $this->totalPages;
    }
}
