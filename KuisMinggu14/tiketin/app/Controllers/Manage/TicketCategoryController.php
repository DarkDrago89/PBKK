<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Ticket Management: kategori, harga, kuota, periode jual, batas beli (FR-018 s.d. FR-025). */
class TicketCategoryController extends BaseController
{
    public function create(int $eventId): RedirectResponse
    {
        $event = $this->ownedEvent($eventId);
        $data  = $this->collect() + ['event_id' => $eventId, 'reserved_qty' => 0, 'sold_qty' => 0];

        if ($err = $this->periodError($data, $event)) {
            return redirect()->back()->withInput()->with('error', $err);
        }

        $model = model(TicketCategoryModel::class);
        if (! $model->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }
        ActivityLogModel::record('ticket.create', "Kategori tiket {$data['ticket_name']} (" . rupiah($data['price']) . ", kuota {$data['quota']}) untuk \"{$event['event_name']}\"");

        return redirect()->to('/manage/events/' . $eventId . '#tiket')->with('success', "Kategori tiket {$data['ticket_name']} ditambahkan.");
    }

    public function update(int $id): RedirectResponse
    {
        $ticket = model(TicketCategoryModel::class)->find($id) ?? $this->notFound();
        $event  = $this->ownedEvent((int) $ticket['event_id']);
        $data   = $this->collect();

        // Kuota tidak boleh lebih kecil dari tiket yang sudah dipesan/terjual (mencegah stok minus).
        $used = (int) $ticket['reserved_qty'] + (int) $ticket['sold_qty'];
        if ((int) $data['quota'] < $used) {
            return redirect()->back()->with('error', "Kuota minimal {$used} karena tiket sudah dipesan/terjual sebanyak itu.");
        }
        if ($err = $this->periodError($data, $event)) {
            return redirect()->back()->with('error', $err);
        }

        $model = model(TicketCategoryModel::class);
        if (! $model->update($id, $data)) {
            return redirect()->back()->with('errors', $model->errors());
        }
        ActivityLogModel::record('ticket.update', "Mengubah kategori tiket {$data['ticket_name']} pada \"{$event['event_name']}\"");

        return redirect()->to('/manage/events/' . $event['id'] . '#tiket')->with('success', 'Kategori tiket diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $ticket = model(TicketCategoryModel::class)->find($id) ?? $this->notFound();
        $event  = $this->ownedEvent((int) $ticket['event_id']);

        if (model(BookingItemModel::class)->where('ticket_category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori sudah pernah dipesan. Nonaktifkan saja agar histori transaksi tetap utuh.');
        }
        model(TicketCategoryModel::class)->delete($id);
        ActivityLogModel::record('ticket.delete', "Menghapus kategori tiket {$ticket['ticket_name']} dari \"{$event['event_name']}\"");

        return redirect()->to('/manage/events/' . $event['id'] . '#tiket')->with('success', 'Kategori tiket dihapus.');
    }

    private function ownedEvent(int $id): array
    {
        $event = model(EventModel::class)->find($id);
        if (! $event || ! $this->canManageEvent($event)) {
            $this->notFound('Event tidak ditemukan.');
        }

        return $event;
    }

    private function collect(): array
    {
        $p = $this->request->getPost();

        return [
            'ticket_name'   => trim((string) ($p['ticket_name'] ?? '')),
            'description'   => trim((string) ($p['description'] ?? '')) ?: null,
            'price'         => (int) ($p['price'] ?? 0),
            'quota'         => (int) ($p['quota'] ?? 0),
            'max_per_order' => (int) ($p['max_per_order'] ?? 5),
            'sale_start'    => str_replace('T', ' ', (string) ($p['sale_start'] ?? '')) . (strlen((string) ($p['sale_start'] ?? '')) === 16 ? ':00' : ''),
            'sale_end'      => str_replace('T', ' ', (string) ($p['sale_end'] ?? '')) . (strlen((string) ($p['sale_end'] ?? '')) === 16 ? ':00' : ''),
            'status'        => ($p['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
        ];
    }

    /** Periode penjualan harus valid dan berakhir paling lambat saat acara dimulai. */
    private function periodError(array $d, array $event): ?string
    {
        if (! strtotime($d['sale_start']) || ! strtotime($d['sale_end'])) {
            return 'Periode penjualan wajib diisi.';
        }
        if ($d['sale_end'] <= $d['sale_start']) {
            return 'Akhir penjualan harus setelah awal penjualan.';
        }
        if ($d['sale_end'] > $event['event_date'] . ' ' . $event['start_time']) {
            return 'Penjualan harus ditutup paling lambat saat acara dimulai (' . tgl($event['event_date']) . ' ' . jam($event['start_time']) . ').';
        }

        return null;
    }
}
