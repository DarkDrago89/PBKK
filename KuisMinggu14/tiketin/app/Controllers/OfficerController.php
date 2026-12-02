<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\EventModel;
use App\Services\CheckInService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/** Halaman Ticket Officer: pilih acara -> scan QR -> hasil validasi (PRD §9.4). */
class OfficerController extends BaseController
{
    public function index(): string
    {
        $model = model(EventModel::class)->withSummary()
            ->whereIn('events.status', ['published', 'archived'])
            ->where('events.event_date >=', date('Y-m-d', strtotime('-7 days')));

        match ($this->user['role']) {
            'officer'   => $model->join('event_officers', 'event_officers.event_id = events.id')
                ->where('event_officers.officer_id', $this->user['id']),
            'organizer' => $model->where('events.organizer_id', $this->user['id']),
            default     => null,
        };

        $events  = $model->orderBy('events.event_date')->findAll();
        $service = new CheckInService();
        foreach ($events as &$e) {
            $e['attendance'] = $service->summary((int) $e['id']);
        }

        return view('officer/index', ['title' => 'Check-in Acara', 'events' => $events]);
    }

    public function scan(int $eventId): string
    {
        $event   = $this->scannableEvent($eventId);
        $service = new CheckInService();

        return view('officer/scan', [
            'title'      => 'Scan QR - ' . $event['event_name'],
            'event'      => $event,
            'attendance' => $service->summary($eventId),
            'history'    => $service->history($eventId),
            'result'     => session()->getFlashdata('scan_result'),
        ]);
    }

    /** POST /officer/scan/{id}: dipanggil kamera (AJAX/JSON) atau form input manual. */
    public function checkIn(int $eventId): ResponseInterface|RedirectResponse
    {
        $event   = $this->scannableEvent($eventId);
        $service = new CheckInService();
        $result  = $service->validate((string) $this->request->getPost('code'), $event, $this->user);

        ActivityLogModel::record(
            'checkin.' . $result['status'],
            ($result['ticket']['ticket_code'] ?? 'kode tidak dikenal') . " @ {$event['event_name']}: {$result['message']}",
        );

        if ($this->request->isAJAX()) {
            $t = $result['ticket'];

            return $this->response->setJSON([
                'status'     => $result['status'],
                'message'    => $result['message'],
                'ticket'     => $t ? [
                    'code'     => $t['ticket_code'],
                    'name'     => $t['attendee_name'],
                    'category' => $t['ticket_name'],
                    'booking'  => $t['booking_code'],
                    'used_at'  => $t['used_at'] ? tgl($t['used_at'], false, true) : null,
                ] : null,
                'attendance' => $service->summary($eventId),
                'csrf'       => csrf_hash(),
            ]);
        }

        return redirect()->to('/officer/scan/' . $eventId)->with('scan_result', $result);
    }

    private function scannableEvent(int $id): array
    {
        $event = model(EventModel::class)->find($id);
        if (! $event || ! (new CheckInService())->canScan($this->user, $event)) {
            $this->notFound('Acara tidak ditemukan atau Anda tidak ditugaskan di acara ini.');
        }

        return $event;
    }
}
