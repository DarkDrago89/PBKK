<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table         = 'ticket_categories';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'event_id', 'ticket_name', 'description', 'price', 'quota', 'reserved_qty', 'sold_qty',
        'max_per_order', 'sale_start', 'sale_end', 'status',
    ];

    protected $validationRules = [
        'ticket_name'   => ['label' => 'Nama kategori tiket', 'rules' => 'required|min_length[2]|max_length[60]'],
        'description'   => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[255]'],
        'price'         => ['label' => 'Harga', 'rules' => 'required|is_natural|less_than_equal_to[100000000]'],
        'quota'         => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[100000]'],
        'max_per_order' => ['label' => 'Maks. per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[10]'],
        'sale_start'    => ['label' => 'Mulai dijual', 'rules' => 'required|valid_date'],
        'sale_end'      => ['label' => 'Ditutup', 'rules' => 'required|valid_date'],
        'status'        => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
    ];

    /** Sisa tiket tersedia (PRD §8.4). */
    public static function available(array $t): int
    {
        return max(0, (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty']);
    }

    /**
     * Status penjualan untuk ditampilkan ke customer (FR-023, FR-024).
     *
     * @return array{0: bool, 1: string} [bisa dibeli?, label]
     */
    public static function saleState(array $t): array
    {
        $now = date('Y-m-d H:i:s');

        return match (true) {
            $t['status'] !== 'active'       => [false, 'Tidak dijual'],
            $now < $t['sale_start']          => [false, 'Dibuka ' . date('d M H:i', strtotime($t['sale_start']))],
            $now > $t['sale_end']            => [false, 'Penjualan ditutup'],
            self::available($t) <= 0         => [false, 'Habis terjual'],
            default                          => [true, 'Tersedia'],
        };
    }

    public function forEvent(int $eventId, bool $activeOnly = false): array
    {
        $q = $this->where('event_id', $eventId);
        if ($activeOnly) {
            $q->where('status', 'active');
        }

        return $q->orderBy('price', 'ASC')->findAll();
    }
}
