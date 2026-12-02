<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use Throwable;

/**
 * Pembayaran (FR-036 s.d. FR-044) dan pemrosesan callback/webhook (PRD §11.5).
 *
 * Gateway yang dipakai pada versi ini adalah "TiketPay Sandbox" (simulator internal).
 * Sandbox mengirim notifikasi lewat jalur yang sama dengan gateway sungguhan:
 * payload + signature HMAC-SHA256 -> handleNotification(). Mengganti ke Midtrans/Xendit
 * cukup dengan menyesuaikan format payload & fungsi signature().
 */
class PaymentService
{
    private BaseConnection $db;
    private Tiketin $config;

    public function __construct()
    {
        $this->db     = db_connect();
        $this->config = config(Tiketin::class);
    }

    /** FR-037: buat transaksi pembayaran untuk booking pending. */
    public function create(array $booking, string $method): array
    {
        if (! array_key_exists($method, $this->config->paymentMethods)) {
            throw new BusinessException('Metode pembayaran tidak dikenal.');
        }
        if ($booking['status'] !== 'pending') {
            throw new BusinessException('Booking ini tidak sedang menunggu pembayaran.');
        }
        if ($booking['expired_at'] < date('Y-m-d H:i:s')) {
            throw new BusinessException('Batas waktu pembayaran sudah lewat.');
        }

        $payments = model(PaymentModel::class);
        $now      = date('Y-m-d H:i:s');

        // Satu booking boleh beberapa percobaan, tetapi hanya satu yang aktif (PRD §8.3)
        $this->db->query(
            "UPDATE payments SET payment_status = 'failed', updated_at = ? WHERE booking_id = ? AND payment_status = 'pending'",
            [$now, $booking['id']],
        );

        $reference = 'PAY-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $va        = str_starts_with($method, 'va_') || $method === 'transfer'
            ? ($method === 'transfer' ? '1234567890 (BCA a.n. PT Tiketin)' : '8808' . str_pad((string) $booking['id'], 4, '0', STR_PAD_LEFT) . random_int(100000, 999999))
            : null;

        $id = $payments->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $reference,
            'payment_method'    => $method,
            'va_number'         => $va,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
        ]);

        return $payments->find($id);
    }

    /** Acara gratis (total Rp0): tidak lewat gateway, langsung lunas & e-ticket terbit. */
    public function settleFree(array $booking): string
    {
        if ((int) $booking['total_amount'] !== 0 || $booking['status'] !== 'pending') {
            throw new BusinessException('Booking ini bukan booking gratis yang menunggu konfirmasi.');
        }
        $id = model(PaymentModel::class)->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => 'FREE-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2))),
            'payment_method'    => 'free',
            'amount'            => 0,
            'payment_status'    => 'pending',
        ]);

        return $this->markPaid(model(PaymentModel::class)->find($id));
    }

    /** Signature yang wajib dikirim gateway. Data diikat: event, referensi, status, nominal. */
    public function signature(array $payload): string
    {
        $data = implode('|', [
            $payload['event_id'] ?? '',
            $payload['reference'] ?? '',
            $payload['status'] ?? '',
            $payload['amount'] ?? '',
        ]);

        return hash_hmac('sha256', $data, $this->config->webhookSecret);
    }

    /**
     * Proses notifikasi pembayaran (FR-039 s.d. FR-041).
     *  1. verifikasi signature          4. cocokkan nominal
     *  2. idempotensi (event_id unik)   5. transisi status yang sah
     *  3. cari pembayaran by referensi  6. simpan log untuk audit
     *
     * @return array{http:int, result:string}
     */
    public function handleNotification(array $payload, ?string $signature): array
    {
        $eventId = (string) ($payload['event_id'] ?? '');
        $sigOk   = $signature !== null && $signature !== '' && hash_equals($this->signature($payload), $signature);
        $payment = null;

        $outcome = (function () use ($payload, $eventId, $sigOk, &$payment): array {
            if ($eventId === '' || empty($payload['reference']) || empty($payload['status']) || ! isset($payload['amount'])) {
                return [400, 'rejected: payload tidak lengkap'];
            }
            if (! $sigOk) {
                return [401, 'rejected: signature tidak valid'];
            }
            $dup = model(PaymentLogModel::class)->where('gateway_event_id', $eventId)
                ->like('result', 'processed', 'after')->countAllResults();
            if ($dup > 0) {
                return [200, 'ignored: notifikasi duplikat (idempoten)'];
            }

            $payment = model(PaymentModel::class)->where('payment_reference', $payload['reference'])->first();
            if (! $payment) {
                return [404, 'rejected: referensi tidak ditemukan'];
            }
            if ((int) $payload['amount'] !== (int) $payment['amount']) {
                return [422, 'rejected: nominal tidak sesuai'];
            }

            return match ($payload['status']) {
                'paid'              => [200, 'processed: ' . $this->markPaid($payment)],
                'failed', 'expired' => [200, 'processed: ' . $this->markFailed($payment, $payload['status'])],
                default             => [422, 'rejected: status tidak dikenal'],
            };
        })();

        model(PaymentLogModel::class)->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $eventId !== '' ? mb_substr($eventId, 0, 60) : '-',
            'payload'          => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'signature_valid'  => $sigOk ? 1 : 0,
            'result'           => $outcome[1],
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);

        return ['http' => $outcome[0], 'result' => $outcome[1]];
    }

    /**
     * Pembayaran sukses: payment paid -> booking paid -> stok reserved pindah ke sold
     * -> e-ticket terbit. Semua dalam satu transaksi; guard status membuat proses idempoten.
     */
    public function markPaid(array $payment, ?int $verifiedBy = null): string
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $this->db->query(
                "UPDATE payments SET payment_status = 'paid', paid_at = ?, verified_by = ?, updated_at = ?
                 WHERE id = ? AND payment_status = 'pending'",
                [$now, $verifiedBy, $now, $payment['id']],
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return 'pembayaran sudah diproses sebelumnya';
            }

            $this->db->query(
                "UPDATE bookings SET status = 'paid', paid_at = ?, updated_at = ? WHERE id = ? AND status = 'pending'",
                [$now, $now, $payment['booking_id']],
            );
            if ($this->db->affectedRows() !== 1) {
                // Booking sudah expired/batal & stok sudah dilepas -> dana harus dikembalikan.
                $this->db->query("UPDATE payments SET payment_status = 'refunded' WHERE id = ?", [$payment['id']]);
                $this->db->transCommit();

                return 'booking tidak lagi pending, dana ditandai refund';
            }

            foreach (model(BookingItemModel::class)->where('booking_id', $payment['booking_id'])->findAll() as $it) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ?, updated_at = ?
                     WHERE id = ? AND reserved_qty >= ?',
                    [$it['quantity'], $it['quantity'], $now, $it['ticket_category_id'], $it['quantity']],
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new \RuntimeException('Inkonsistensi stok pada kategori tiket #' . $it['ticket_category_id']);
                }
            }

            $this->db->query(
                "UPDATE payments SET payment_status = 'failed', updated_at = ? WHERE booking_id = ? AND id != ? AND payment_status = 'pending'",
                [$now, $payment['booking_id'], $payment['id']],
            );

            $issued = (new TicketService())->issueForBooking((int) $payment['booking_id']);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $booking = model(BookingModel::class)->find($payment['booking_id']);
        ActivityLogModel::record(
            'payment.paid',
            "Pembayaran {$payment['payment_reference']} lunas, {$issued} e-ticket terbit untuk {$booking['booking_code']}",
            $verifiedBy ?? (int) $booking['user_id'],
        );

        return "lunas, {$issued} e-ticket terbit";
    }

    public function markFailed(array $payment, string $status): string
    {
        $this->db->query(
            'UPDATE payments SET payment_status = ?, updated_at = ? WHERE id = ? AND payment_status = ?',
            [$status, date('Y-m-d H:i:s'), $payment['id'], 'pending'],
        );

        return $this->db->affectedRows() === 1 ? "pembayaran {$status}" : 'status pembayaran sudah final';
    }

    /** Payload notifikasi yang dibuat simulator TiketPay Sandbox. */
    public function sandboxPayload(array $payment, string $status): array
    {
        $payload = [
            'event_id'  => 'evt_' . bin2hex(random_bytes(8)),
            'reference' => $payment['payment_reference'],
            'status'    => $status,
            'amount'    => (int) $payment['amount'],
            'method'    => $payment['payment_method'],
            'paid_at'   => date('c'),
        ];

        return [$payload, $this->signature($payload)];
    }
}
