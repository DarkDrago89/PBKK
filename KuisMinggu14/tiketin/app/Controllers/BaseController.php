<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Controller dasar: menyediakan $this->user (user login) dan helper kecil.
 * Logika bisnis TIDAK ditulis di controller, melainkan di app/Services (PRD §18).
 */
abstract class BaseController extends Controller
{
    /** @var array{id:int,name:string,email:string,role:string}|null */
    protected ?array $user = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->user = current_user();
    }

    protected function notFound(string $message = 'Data tidak ditemukan.'): never
    {
        throw PageNotFoundException::forPageNotFound($message);
    }

    /** Hanya admin, atau organizer pemilik event (PRD §3 catatan *). */
    protected function canManageEvent(array $event): bool
    {
        return $this->user['role'] === 'admin'
            || ($this->user['role'] === 'organizer' && (int) $event['organizer_id'] === $this->user['id']);
    }
}
