<?php
namespace App\Services;

use App\Contracts\ExportableInterface;

/**
 * Class CsvExporter
 *
 * Implementasi ExportableInterface untuk format CSV (laporan reservasi).
 * Menerapkan: Abstraction (implements interface), Polymorphism.
 */
class CsvExporter implements ExportableInterface
{
    /**
     * Mengirim file CSV ke browser sebagai download.
     *
     * @param array  $data     Baris data: array of associative array (key = judul kolom)
     * @param string $filename Nama file tanpa ekstensi
     */
    public function export(array $data, string $filename): mixed
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 agar Excel membaca karakter dengan benar

        if (!empty($data)) {
            // Pemisah ';' agar langsung terbaca per kolom di Excel regional Indonesia
            fputcsv($out, array_keys($data[0]), ';');
            foreach ($data as $row) {
                fputcsv($out, array_map([$this, 'safeCell'], array_values($row)), ';');
            }
        }

        fclose($out);
        return null;
    }

    public function getFormat(): string
    {
        return 'csv';
    }

    /**
     * Mencegah CSV/formula injection: sel yang diawali = + - @ diberi tanda kutip.
     */
    private function safeCell(mixed $value): string
    {
        $text = Text::plain($value);
        return preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;
    }
}
