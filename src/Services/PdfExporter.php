<?php
namespace App\Services;

use App\Contracts\ExportableInterface;

/**
 * Class PdfExporter
 *
 * Implementasi ExportableInterface untuk invoice PDF.
 *  - Jika library Dompdf terpasang (composer require dompdf/dompdf) -> file PDF asli.
 *  - Jika belum -> invoice HTML siap cetak; browser langsung membuka dialog print
 *    sehingga bisa "Save as PDF". Aplikasi tetap berjalan tanpa Composer.
 * Menerapkan: Abstraction (implements interface), Polymorphism, Encapsulation.
 */
class PdfExporter implements ExportableInterface
{
    private string $viewFile;

    public function __construct(?string $viewFile = null)
    {
        $this->viewFile = $viewFile ?? __DIR__ . '/../../views/reservations/invoice.php';
    }

    /**
     * @param array  $data     Variabel untuk view invoice (reservation, breakdown, appName, ...)
     * @param string $filename Nama file tanpa ekstensi
     */
    public function export(array $data, string $filename): mixed
    {
        $usePdfLib = class_exists('\\Dompdf\\Dompdf');
        $data['printMode'] = !$usePdfLib;

        $html = $this->render($data);

        if ($usePdfLib) {
            $dompdfClass = '\\Dompdf\\Dompdf';
            $dompdf = new $dompdfClass(['defaultFont' => 'DejaVu Sans']);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream($filename . '.pdf', ['Attachment' => false]);
            return null;
        }

        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        return null;
    }

    public function getFormat(): string
    {
        return 'pdf';
    }

    private function render(array $data): string
    {
        extract($data);
        ob_start();
        require $this->viewFile;
        return (string) ob_get_clean();
    }
}
