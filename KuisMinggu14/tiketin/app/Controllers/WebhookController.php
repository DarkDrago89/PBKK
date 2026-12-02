<?php

namespace App\Controllers;

use App\Services\PaymentService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /webhooks/payment  (FR-039, FR-040)
 *
 * Header : X-Tiketin-Signature: hex(HMAC-SHA256("event_id|reference|status|amount", secret))
 * Body   : {"event_id":"evt_..","reference":"PAY-..","status":"paid|failed|expired","amount":105000}
 *
 * Dikecualikan dari CSRF (dipanggil server gateway). Aman karena signature,
 * pencocokan nominal, guard transisi status, dan idempotensi event_id.
 */
class WebhookController extends BaseController
{
    public function payment(): ResponseInterface
    {
        try {
            $payload = $this->request->getJSON(true) ?? $this->request->getPost() ?? [];
        } catch (\Throwable) {
            $payload = []; // body bukan JSON valid -> ditolak sebagai payload tidak lengkap
        }
        $result  = (new PaymentService())->handleNotification(
            is_array($payload) ? $payload : [],
            $this->request->getHeaderLine('X-Tiketin-Signature') ?: null,
        );

        return $this->response->setStatusCode($result['http'])->setJSON($result);
    }
}
