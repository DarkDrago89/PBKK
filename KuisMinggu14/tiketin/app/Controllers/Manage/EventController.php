<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\CheckInService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Tiketin;

/**
 * Event Management (FR-008 s.d. FR-015) untuk Super Admin & Event Organizer.
 * Organizer hanya dapat mengelola event miliknya; event milik organizer lain dijawab 404.
 */
class EventController extends BaseController
{
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $model  = model(EventModel::class)->withSummary()->ownedBy($this->user);

        if (array_key_exists($status, EventModel::STATUS_LABELS)) {
            $model->where('events.status', $status);
        }
        if ($q !== '') {
            $model->like('events.event_name', $q);
        }

        return view('manage/events/index', [
            'title'  => 'Kelola Event',
            'events' => $model->orderBy('events.event_date', 'DESC')->paginate(10),
            'pager'  => model(EventModel::class)->pager,
            'status' => $status,
            'q'      => $q,
        ]);
    }

    public function new(): string
    {
        return view('manage/events/form', $this->formData(null));
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->rules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($err = $this->timeError(true)) {
            return redirect()->back()->withInput()->with('errors', ['end_time' => $err]);
        }

        $model = model(EventModel::class);
        $data  = $this->collect();
        $data['slug']         = $model->uniqueSlug($data['event_name']);
        $data['organizer_id'] = $this->user['role'] === 'admin'
            ? (int) ($this->request->getPost('organizer_id') ?: $this->user['id'])
            : $this->user['id'];
        $data['status'] = 'draft'; // dipublikasikan lewat status() setelah kategori tiket ditambahkan
        $data['poster'] = $this->storePoster();

        $id = $model->insert($data);
        ActivityLogModel::record('event.create', "Membuat event \"{$data['event_name']}\" ({$data['status']})");

        return redirect()->to('/manage/events/' . $id)
            ->with('success', 'Event dibuat. Langkah berikutnya: tambahkan kategori tiket (harga & kuota).');
    }

    public function show(int $id): string
    {
        $event = $this->ownedEvent($id, true);

        return view('manage/events/show', [
            'title'     => $event['event_name'],
            'event'     => $event,
            'tickets'   => model(TicketCategoryModel::class)->forEvent($id),
            'officers'  => model(EventOfficerModel::class)->select('event_officers.*, users.name, users.email')
                ->join('users', 'users.id = event_officers.officer_id')->where('event_id', $id)->findAll(),
            'allOfficers' => model(UserModel::class)->byRole('officer'),
            'bookings'  => model(BookingModel::class)->withDetail()->where('bookings.event_id', $id)
                ->orderBy('bookings.id', 'DESC')->findAll(8),
            'attendance' => (new CheckInService())->summary($id),
            'requireApproval' => config(Tiketin::class)->requireApproval,
        ]);
    }

    public function edit(int $id): string
    {
        return view('manage/events/form', $this->formData($this->ownedEvent($id)));
    }

    public function update(int $id): RedirectResponse
    {
        $event = $this->ownedEvent($id);
        if (! $this->validate($this->rules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($err = $this->timeError(false)) {
            return redirect()->back()->withInput()->with('errors', ['end_time' => $err]);
        }

        $data = $this->collect();
        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = model(EventModel::class)->uniqueSlug($data['event_name'], $id);
        }
        if ($this->user['role'] === 'admin' && $this->request->getPost('organizer_id')) {
            $data['organizer_id'] = (int) $this->request->getPost('organizer_id');
        }
        if ($poster = $this->storePoster()) {
            $this->deletePoster($event['poster']);
            $data['poster'] = $poster;
        }

        model(EventModel::class)->update($id, $data);
        ActivityLogModel::record('event.update', "Mengubah event \"{$data['event_name']}\"");

        return redirect()->to('/manage/events/' . $id)->with('success', 'Perubahan event disimpan.');
    }

    /** FR-010: hapus bila belum ada transaksi; jika sudah, wajib diarsipkan agar histori utuh. */
    public function delete(int $id): RedirectResponse
    {
        $event = $this->ownedEvent($id);
        if (model(BookingModel::class)->where('event_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Event sudah memiliki transaksi sehingga tidak bisa dihapus. Gunakan "Arsipkan".');
        }
        model(EventModel::class)->delete($id); // soft delete
        ActivityLogModel::record('event.delete', "Menghapus event \"{$event['event_name']}\"");

        return redirect()->to('/manage/events')->with('success', 'Event dihapus.');
    }

    /** FR-015 + alur persetujuan (PRD §5.1): draft -> review -> published -> archived. */
    public function status(int $id): RedirectResponse
    {
        $event   = $this->ownedEvent($id);
        $action  = (string) $this->request->getPost('action');
        $isAdmin = $this->user['role'] === 'admin';
        $approval = config(Tiketin::class)->requireApproval;

        $tickets = model(TicketCategoryModel::class)->where(['event_id' => $id, 'status' => 'active'])->countAllResults();

        [$to, $msg] = match (true) {
            $action === 'submit' && $event['status'] === 'draft'                   => ['review', 'Event diajukan dan menunggu persetujuan admin.'],
            $action === 'publish' && ($isAdmin || ! $approval)
                && in_array($event['status'], ['draft', 'review'], true)            => ['published', 'Event dipublikasikan dan tampil di katalog.'],
            $action === 'reject' && $isAdmin && $event['status'] === 'review'      => ['draft', 'Pengajuan dikembalikan ke organizer (draft).'],
            $action === 'unpublish' && $event['status'] === 'published'            => ['draft', 'Event ditarik dari katalog.'],
            $action === 'archive' && $event['status'] !== 'archived'               => ['archived', 'Event diarsipkan.'],
            $action === 'restore' && $event['status'] === 'archived'               => ['draft', 'Event dipulihkan sebagai draft.'],
            default                                                                => [null, 'Aksi tidak diizinkan untuk status event saat ini.'],
        };

        if ($to === null) {
            return redirect()->back()->with('error', $msg);
        }
        if (in_array($to, ['review', 'published'], true) && $tickets === 0) {
            return redirect()->back()->with('error', 'Tambahkan minimal satu kategori tiket aktif sebelum mengajukan/mempublikasikan event.');
        }

        model(EventModel::class)->update($id, ['status' => $to]);
        ActivityLogModel::record('event.status', "Status event \"{$event['event_name']}\": {$event['status']} -> {$to}");

        return redirect()->back()->with('success', $msg);
    }

    /** Daftar peserta + status kehadiran (FR-060, FR-066). */
    public function participants(int $id): string
    {
        $event = $this->ownedEvent($id, true);
        $q     = trim((string) $this->request->getGet('q'));

        $model = model(\App\Models\ETicketModel::class)->withDetail()->where('events.id', $id);
        if ($q !== '') {
            $model->groupStart()->like('e_tickets.attendee_name', $q)->orLike('e_tickets.ticket_code', $q)
                ->orLike('bookings.booking_code', $q)->groupEnd();
        }

        return view('manage/events/participants', [
            'title'        => 'Peserta - ' . $event['event_name'],
            'event'        => $event,
            'participants' => $model->orderBy('e_tickets.attendee_name')->findAll(),
            'attendance'   => (new CheckInService())->summary($id),
            'q'            => $q,
        ]);
    }

    public function assignOfficer(int $id): RedirectResponse
    {
        $event   = $this->ownedEvent($id);
        $officer = model(UserModel::class)->withRole()->where('roles.role_name', 'officer')
            ->where('users.id', (int) $this->request->getPost('officer_id'))->first();
        if (! $officer) {
            return redirect()->back()->with('error', 'Pilih ticket officer yang valid.');
        }
        $exists = model(EventOfficerModel::class)->where(['event_id' => $id, 'officer_id' => $officer['id']])->countAllResults();
        if (! $exists) {
            model(EventOfficerModel::class)->insert(['event_id' => $id, 'officer_id' => $officer['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
            ActivityLogModel::record('event.officer', "Menugaskan {$officer['name']} ke event \"{$event['event_name']}\"");
        }

        return redirect()->back()->with('success', "{$officer['name']} ditugaskan sebagai petugas check-in.");
    }

    public function removeOfficer(int $id, int $officerId): RedirectResponse
    {
        $this->ownedEvent($id);
        model(EventOfficerModel::class)->where(['event_id' => $id, 'officer_id' => $officerId])->delete();

        return redirect()->back()->with('success', 'Penugasan petugas dicabut.');
    }

    /* ------------------------------------------------------------------ */

    private function ownedEvent(int $id, bool $summary = false): array
    {
        $model = model(EventModel::class);
        $event = $summary ? $model->withSummary()->where('events.id', $id)->first() : $model->find($id);
        if (! $event || ! $this->canManageEvent($event)) {
            $this->notFound('Event tidak ditemukan.');
        }
        if ($summary) {
            $event += model(EventCategoryModel::class)->select('category_name')->find($event['category_id']) ?? [];
        }

        return $event;
    }

    private function formData(?array $event): array
    {
        return [
            'title'      => $event ? 'Edit Event' : 'Buat Event Baru',
            'event'      => $event,
            'categories' => model(EventCategoryModel::class)->orderBy('category_name')->findAll(),
            'organizers' => $this->user['role'] === 'admin' ? model(UserModel::class)->byRole('organizer') : [],
        ];
    }

    private function rules(bool $isNew): array
    {
        $rules = [
            'event_name'  => ['label' => 'Nama event', 'rules' => 'required|min_length[5]|max_length[150]'],
            'category_id' => ['label' => 'Kategori', 'rules' => 'required|is_not_unique[event_categories.id]'],
            'description' => ['label' => 'Deskripsi', 'rules' => 'required|min_length[20]'],
            'event_date'  => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]'],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]'],
            'venue'       => ['label' => 'Venue', 'rules' => 'required|max_length[120]'],
            'address'     => ['label' => 'Alamat', 'rules' => 'required|max_length[255]'],
            'city'        => ['label' => 'Kota', 'rules' => 'required|max_length[60]'],
        ];
        // Validasi upload poster: tipe MIME asli, ukuran, dimensi (PRD §7.3)
        $file = $this->request->getFile('poster');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['poster'] = ['label' => 'Poster', 'rules' => 'uploaded[poster]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|max_size[poster,2048]'];
        }
        return $rules;
    }

    /** Validasi lintas-field: tanggal tidak lampau (event baru) & jam selesai > jam mulai. */
    private function timeError(bool $isNew): ?string
    {
        $p = $this->request->getPost();
        if (($p['end_time'] ?? '') <= ($p['start_time'] ?? '')) {
            return 'Jam selesai harus setelah jam mulai.';
        }
        if ($isNew && ($p['event_date'] ?? '') < date('Y-m-d')) {
            return 'Tanggal acara tidak boleh di masa lalu.';
        }

        return null;
    }

    private function collect(): array
    {
        $p = $this->request->getPost();

        return [
            'category_id' => (int) $p['category_id'],
            'event_name'  => trim($p['event_name']),
            'description' => trim($p['description']),
            'event_date'  => $p['event_date'],
            'start_time'  => $p['start_time'] . ':00',
            'end_time'    => $p['end_time'] . ':00',
            'venue'       => trim($p['venue']),
            'address'     => trim($p['address']),
            'city'        => trim($p['city']),
        ];
    }

    /** Simpan poster dengan nama acak di folder tanpa eksekusi PHP (public/uploads/posters/.htaccess). */
    private function storePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $name = $file->getRandomName();
        $file->move(FCPATH . 'uploads/posters', $name);

        return $name;
    }

    private function deletePoster(?string $name): void
    {
        if ($name && is_file($path = FCPATH . 'uploads/posters/' . basename($name))) {
            @unlink($path);
        }
    }
}
