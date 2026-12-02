<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\ETicketModel;
use App\Services\QRCodeService;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

/** E-ticket milik customer (FR-048, FR-049, FR-051). */
class TicketController extends BaseController
{
    public function index(): string
    {
        $tab   = $this->request->getGet('tab') === 'past' ? 'past' : 'upcoming';
        $model = model(ETicketModel::class)->withDetail()
            ->where('bookings.user_id', $this->user['id'])
            ->whereIn('bookings.status', ['paid', 'refunded']);
        $tab === 'past'
            ? $model->where('events.event_date <', date('Y-m-d'))->orderBy('events.event_date', 'DESC')
            : $model->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date', 'ASC');

        $tickets = $model->orderBy('e_tickets.id')->findAll();
        $qr      = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $t['status'] === 'valid' ? $qr->dataUri($t['qr_token']) : null;
        }

        return view('customer/tickets', ['title' => 'Tiket Saya - TIKETIN', 'tickets' => $tickets, 'tab' => $tab]);
    }

    public function show(string $code): string
    {
        $ticket       = $this->ownedTicket($code);
        $ticket['qr'] = (new QRCodeService())->dataUri($ticket['qr_token']);

        return view('customer/ticket_detail', ['title' => 'E-Ticket ' . $ticket['ticket_code'], 'ticket' => $ticket]);
    }

    /** Unduh e-ticket PDF (FR-049). */
    public function pdf(string $code): ResponseInterface
    {
        $ticket       = $this->ownedTicket($code);
        $ticket['qr'] = (new QRCodeService())->dataUri($ticket['qr_token']);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('pdf/ticket', ['t' => $ticket]));
        $pdf->setPaper('A5', 'landscape');
        $pdf->render();

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="E-Ticket-' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($pdf->output());
    }

    private function ownedTicket(string $code): array
    {
        $ticket = model(ETicketModel::class)->withDetail()->where('e_tickets.ticket_code', strtoupper($code))->first();
        if (! $ticket || (int) $ticket['user_id'] !== $this->user['id']) {
            $this->notFound('Tiket tidak ditemukan.');
        }

        return $ticket;
    }
}
