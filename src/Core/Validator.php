<?php
namespace App\Core;

/**
 * Class Validator
 * 
 * Utilitas validasi dan sanitasi input.
 * Menerapkan: Static Method, Encapsulation.
 */
class Validator
{
    /** @var array Daftar error validasi */
    private array $errors = [];

    /**
     * Sanitasi input string (menghapus tag HTML & trim spasi).
     * Static method.
     * 
     * @param string $input Input mentah dari user
     * @return string Input yang sudah disanitasi
     */
    public static function sanitize(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validasi bahwa field wajib diisi (tidak kosong).
     * 
     * @param string $field Nama field
     * @param mixed $value Nilai field
     * @param string $label Label untuk pesan error
     * @return self
     */
    public function required(string $field, mixed $value, string $label = ''): self
    {
        $label = $label ?: $field;
        if (empty($value) && $value !== '0') {
            $this->errors[$field] = "{$label} wajib diisi.";
        }
        return $this;
    }

    /**
     * Validasi panjang minimum string.
     */
    public function minLength(string $field, mixed $value, int $min, string $label = ''): self
    {
        $label = $label ?: $field;
        if (strlen((string) $value) < $min) {
            $this->errors[$field] = "{$label} minimal {$min} karakter.";
        }
        return $this;
    }

    /**
     * Validasi panjang maksimum string.
     */
    public function maxLength(string $field, mixed $value, int $max, string $label = ''): self
    {
        $label = $label ?: $field;
        if (strlen((string) $value) > $max) {
            $this->errors[$field] = "{$label} maksimal {$max} karakter.";
        }
        return $this;
    }

    /**
     * Validasi format email.
     */
    public function email(string $field, mixed $value, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Format {$label} tidak valid.";
        }
        return $this;
    }

    /**
     * Validasi bahwa nilai berupa angka (numerik).
     */
    public function numeric(string $field, mixed $value, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($value) && !is_numeric($value)) {
            $this->errors[$field] = "{$label} harus berupa angka.";
        }
        return $this;
    }

    /**
     * Validasi bahwa tanggal B harus lebih besar dari tanggal A.
     */
    public function dateAfter(string $field, string $dateA, string $dateB, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($dateA) && !empty($dateB) && strtotime($dateB) <= strtotime($dateA)) {
            $this->errors[$field] = "{$label} harus setelah tanggal check-in.";
        }
        return $this;
    }

    /**
     * Validasi file upload (tipe MIME & ukuran).
     * 
     * @param string $field Nama field file
     * @param array $file Data $_FILES
     * @param array $allowedTypes Tipe MIME yang diizinkan
     * @param int $maxSize Ukuran maks dalam bytes
     * @return self
     */
    public function file(string $field, array $file, array $allowedTypes = [], int $maxSize = 2097152): self
    {
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return $this; // File opsional
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[$field] = "Gagal mengupload file.";
            return $this;
        }

        if (!empty($allowedTypes) && !in_array($file['type'], $allowedTypes)) {
            $this->errors[$field] = "Tipe file tidak diizinkan. Gunakan: " . implode(', ', $allowedTypes);
        }

        if ($file['size'] > $maxSize) {
            $sizeMB = $maxSize / 1024 / 1024;
            $this->errors[$field] = "Ukuran file maksimal {$sizeMB} MB.";
        }

        return $this;
    }

    /**
     * Menambahkan error secara manual.
     */
    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    /**
     * Mengecek apakah validasi lolos (tidak ada error).
     * 
     * @return bool
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Mengecek apakah validasi gagal.
     * 
     * @return bool
     */
    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * Mendapatkan seluruh error.
     * 
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Mendapatkan error pertama.
     * 
     * @return string|null
     */
    public function firstError(): ?string
    {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
}
