<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Registrasi, login, logout (FR-001 s.d. FR-003). */
class AuthController extends BaseController
{
    public function login(): string
    {
        return view('auth/login', ['title' => 'Masuk - TIKETIN']);
    }

    public function processLogin(): RedirectResponse
    {
        if (! $this->validate([
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email'],
            'password' => ['label' => 'Password', 'rules' => 'required'],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $user  = $users->findByEmail((string) $this->request->getPost('email'));

        // Pesan sama untuk email salah & password salah (tidak membocorkan email terdaftar).
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            ActivityLogModel::record('auth.failed', 'Login gagal untuk ' . $this->request->getPost('email'), $user['id'] ?? null);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin TIKETIN.');
        }

        session()->regenerate(true); // cegah session fixation
        session()->set([
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role_name'],
        ]);
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        ActivityLogModel::record('auth.login', "{$user['name']} login sebagai " . role_label($user['role_name']), (int) $user['id']);

        $target = session()->get('redirect_url');
        session()->remove('redirect_url');

        return redirect()->to($target ?: role_home($user['role_name']))
            ->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register(): string
    {
        return view('auth/register', ['title' => 'Daftar - TIKETIN']);
    }

    /** Registrasi publik hanya membuat akun Customer; role lain dibuat oleh admin. */
    public function processRegister(): RedirectResponse
    {
        $rules = [
            'name'             => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'            => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]|is_unique[users.email]'],
            'phone'            => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|0)8[0-9]{7,12}$/]'],
            'password'         => ['label' => 'Password', 'rules' => 'required|min_length[8]|max_length[72]'],
            'password_confirm' => ['label' => 'Konfirmasi password', 'rules' => 'required|matches[password]'],
        ];
        $messages = [
            'email'            => ['is_unique' => 'Email sudah terdaftar. Silakan login.'],
            'phone'            => ['regex_match' => 'Nomor HP tidak valid (contoh: 081234567890).'],
            'password_confirm' => ['matches' => 'Konfirmasi password tidak sama.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $roleId = model(RoleModel::class)->where('role_name', 'customer')->first()['id'];
        $id     = model(UserModel::class)->insert([
            'role_id'  => $roleId,
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone'),
            'password' => $this->request->getPost('password'),
            'status'   => 'active',
        ]);
        ActivityLogModel::record('auth.register', 'Registrasi customer baru: ' . $this->request->getPost('email'), (int) $id);

        return redirect()->to('/login')->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    public function logout(): RedirectResponse
    {
        ActivityLogModel::record('auth.logout', ($this->user['name'] ?? '-') . ' logout');
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda telah keluar.');
    }
}
