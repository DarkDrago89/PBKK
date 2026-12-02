<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Role-Based Access Control (FR-006).
 *
 *   ['filter' => 'auth']                  -> wajib login (role apa saja)
 *   ['filter' => 'auth:customer']         -> hanya customer
 *   ['filter' => 'auth:admin,organizer']  -> admin ATAU organizer
 *
 * Akun yang dinonaktifkan admin (FR-007) langsung dikeluarkan pada request berikutnya.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            if (strtolower($request->getMethod()) === 'get') {
                $session->set('redirect_url', current_url(true)->__toString());
            }

            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = model(UserModel::class)->select('status')->find($session->get('user_id'));
        if (! $user || $user['status'] !== 'active') {
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Akun Anda dinonaktifkan. Hubungi admin TIKETIN.');
        }

        if (! empty($arguments) && ! in_array($session->get('role'), $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON(['status' => 'rejected', 'message' => 'Akses ditolak.']);
            }

            return redirect()->to(role_home($session->get('role')))
                ->with('error', 'Akses ditolak: halaman tersebut khusus ' . implode(' / ', array_map('role_label', $arguments)) . '.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
