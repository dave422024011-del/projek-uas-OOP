<?php
namespace App\Contracts;

/**
 * Interface ExportableInterface
 * 
 * Kontrak untuk class yang bisa melakukan export data (PDF, CSV, dll.).
 * Menerapkan: Abstraction (Interface).
 */
interface ExportableInterface
{
    /**
     * Mengekspor data ke format tertentu.
     * 
     * @param array $data Data yang akan diekspor
     * @param string $filename Nama file output
     * @return mixed
     */
    public function export(array $data, string $filename): mixed;

    /**
     * Mendapatkan tipe/format export.
     * 
     * @return string Misal: 'pdf', 'csv', 'excel'
     */
    public function getFormat(): string;
}
