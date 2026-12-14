<?php
namespace App\Services;

/**
 * Class Text
 *
 * Helper statis untuk teks. Input form disimpan lewat Validator::sanitize()
 * (sudah berupa HTML entity), sehingga:
 *  - e()     : escape untuk HTML TANPA double-encode (agar "D&#039;Angelo" tidak jadi "D&amp;#039;Angelo")
 *  - plain() : kembalikan ke teks biasa (untuk CSV, JSON API, dan email)
 * Menerapkan: Static Method.
 */
class Text
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
    }

    public static function plain(mixed $value): string
    {
        return html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function rupiah(mixed $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}
