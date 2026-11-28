<?php
namespace App\Exceptions;

use Exception;

/**
 * Class AppException
 * 
 * Custom exception untuk error logika bisnis aplikasi.
 * Menerapkan: Inheritance (extends Exception), Constructor.
 */
class AppException extends Exception
{
    /** @var string Konteks error (misal: 'reservation', 'room', 'auth') */
    private string $context;

    /**
     * Constructor.
     * 
     * @param string $message Pesan error
     * @param string $context Konteks modul yang error
     * @param int $code Kode error
     * @param Exception|null $previous Exception sebelumnya (chaining)
     */
    public function __construct(
        string $message = '',
        string $context = 'general',
        int $code = 0,
        ?Exception $previous = null
    ) {
        $this->context = $context;
        parent::__construct($message, $code, $previous);
    }

    /**
     * Mendapatkan konteks error.
     * 
     * @return string
     */
    public function getContext(): string
    {
        return $this->context;
    }

    /**
     * Representasi string error yang lebih informatif.
     * 
     * @return string
     */
    public function __toString(): string
    {
        return "[{$this->context}] Error ({$this->code}): {$this->message}";
    }
}
