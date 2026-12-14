<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;

/**
 * Class EmailLog
 *
 * Model log email simulasi (konfirmasi / pembatalan booking).
 * Menerapkan: Inheritance, Polymorphism (override validate & getSummary).
 */
class EmailLog extends BaseModel
{
    protected string $table = 'email_logs';

    protected array $fillable = ['reservation_id', 'recipient_email', 'subject', 'body', 'type'];

    private array $allowedTypes = ['confirmation', 'cancellation', 'reminder'];

    public function validate(array $data): bool
    {
        $validator = new Validator();
        $validator
            ->required('reservation_id', $data['reservation_id'] ?? '', 'Reservasi')
            ->required('recipient_email', $data['recipient_email'] ?? '', 'Email penerima')
            ->email('recipient_email', $data['recipient_email'] ?? '', 'Email penerima')
            ->required('subject', $data['subject'] ?? '', 'Subjek')
            ->required('body', $data['body'] ?? '', 'Isi email');

        if (!in_array($data['type'] ?? '', $this->allowedTypes, true)) {
            $validator->addError('type', 'Tipe email tidak valid.');
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data log email tidak valid.', 'email');
        }

        return true;
    }

    public function getSummary(array $data): string
    {
        $type = strtoupper($data['type'] ?? '-');
        return "[{$type}] {$data['subject']} → {$data['recipient_email']}";
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword, string $type): array
    {
        $conditions = [];
        $params     = [];

        if ($keyword !== '') {
            $conditions[] = '(e.recipient_email LIKE ? OR e.subject LIKE ? OR r.booking_code LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($params, $like, $like, $like);
        }

        if ($type !== '' && in_array($type, $this->allowedTypes, true)) {
            $conditions[] = 'e.type = ?';
            $params[]     = $type;
        }

        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    public function countFiltered(string $keyword = '', string $type = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $type);
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM `{$this->table}` e JOIN reservations r ON r.id = e.reservation_id {$where}",
            $params
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function searchPaginate(string $keyword = '', string $type = '', int $limit = 10, int $offset = 0): array
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $type);
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        return $this->db->query(
            "SELECT e.*, r.booking_code
             FROM `{$this->table}` e
             JOIN reservations r ON r.id = e.reservation_id
             {$where}
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT {$limit} OFFSET {$offset}",
            $params
        )->fetchAll();
    }

    public function getByReservation(int $reservationId): array
    {
        return $this->db->query(
            "SELECT * FROM `{$this->table}` WHERE reservation_id = ? ORDER BY created_at DESC, id DESC",
            [$reservationId]
        )->fetchAll();
    }
}
