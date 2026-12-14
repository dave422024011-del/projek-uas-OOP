<?php
namespace App\Services;

use App\Models\EmailLog;

/**
 * Class EmailSimulationService
 *
 * Simulasi pengiriman email: email TIDAK benar-benar dikirim, tetapi isi HTML-nya
 * disimpan ke tabel email_logs sehingga dapat di-preview di menu "Log Email Simulasi".
 * Menerapkan: Constructor (dependency injection), Encapsulation.
 */
class EmailSimulationService
{
    private EmailLog $emailLog;
    private string $hotelName;

    public function __construct(EmailLog $emailLog, string $hotelName = 'HotelKu')
    {
        $this->emailLog  = $emailLog;
        $this->hotelName = $hotelName;
    }

    /**
     * @param array $reservation Hasil Reservation::findDetail()
     * @return int|null ID log, atau null jika tamu tidak punya email
     */
    public function sendConfirmation(array $reservation): ?int
    {
        return $this->send($reservation, 'confirmation');
    }

    public function sendCancellation(array $reservation): ?int
    {
        return $this->send($reservation, 'cancellation');
    }

    private function send(array $res, string $type): ?int
    {
        $email = Text::plain($res['guest_email'] ?? '');
        if ($email === '') {
            return null;
        }

        $code = Text::plain($res['booking_code']);

        if ($type === 'confirmation') {
            $subject = "Konfirmasi Reservasi {$code} - {$this->hotelName}";
            $intro   = 'Terima kasih telah memesan kamar di hotel kami. Reservasi Anda telah kami terima dengan rincian berikut:';
        } else {
            $subject = "Pembatalan Reservasi {$code} - {$this->hotelName}";
            $intro   = 'Reservasi Anda telah dibatalkan. Berikut rincian reservasi yang dibatalkan:';
        }

        return $this->emailLog->create([
            'reservation_id'  => (int) $res['id'],
            'recipient_email' => $email,
            'subject'         => $subject,
            'body'            => $this->renderBody($res, $intro),
            'type'            => $type,
        ]);
    }

    private function renderBody(array $res, string $intro): string
    {
        $h = fn($v) => htmlspecialchars(Text::plain($v), ENT_QUOTES, 'UTF-8');

        $rows = [
            'Kode Booking' => $h($res['booking_code']),
            'Nama Tamu'    => $h($res['guest_name']),
            'Kamar'        => $h($res['room_number']) . ' (' . $h($res['room_type']) . ')',
            'Check-in'     => $h(date('d M Y', strtotime($res['check_in_date']))),
            'Check-out'    => $h(date('d M Y', strtotime($res['check_out_date']))),
            'Lama Menginap' => (int) $res['total_nights'] . ' malam',
            'Jumlah Tamu'  => (int) $res['num_guests'] . ' orang',
            'Total Bayar'  => Text::rupiah($res['total_price']) . ' (termasuk pajak 11%)',
        ];

        $tr = '';
        foreach ($rows as $label => $value) {
            $tr .= "<tr><td style=\"padding:6px 12px;color:#64748b\">{$label}</td>"
                 . "<td style=\"padding:6px 12px;font-weight:600\">{$value}</td></tr>";
        }

        return '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;border:1px solid #e2e8f0;border-radius:8px">'
             . '<div style="background:#1e293b;color:#fff;padding:16px 20px;border-radius:8px 8px 0 0;font-size:18px;font-weight:bold">'
             . $h($this->hotelName) . '</div>'
             . '<div style="padding:20px">'
             . '<p>Yth. ' . $h($res['guest_name']) . ',</p>'
             . '<p>' . $intro . '</p>'
             . '<table style="width:100%;border-collapse:collapse;background:#f8fafc">' . $tr . '</table>'
             . '<p style="margin-top:20px;color:#64748b;font-size:12px">'
             . 'Email ini adalah simulasi (tidak dikirim ke alamat sebenarnya).</p>'
             . '</div></div>';
    }
}
