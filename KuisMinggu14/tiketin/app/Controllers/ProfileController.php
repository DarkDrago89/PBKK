<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProfileController extends BaseController
{
    public function index(): string
    {
        return view('profile/index', [
            'title'      => 'Profil Saya - TIKETIN',
            'profile'    => model(UserModel::class)->withRole()->find($this->user['id']),
            'activities' => model(ActivityLogModel::class)->where('user_id', $this->user['id'])->orderBy('id', 'DESC')->findAll(8),
        ]);
    }

    public function update(): RedirectResponse
    {
        if (! $this->validate([
            'name'         => 'required|min_length[3]|max_length[100]',
            'phone'        => 'permit_empty|regex_match[/^(\+62|0)8[0-9]{7,12}$/]',
            'organization' => 'permit_empty|max_length[120]',
        ], ['phone' => ['regex_match' => 'Nomor HP tidak valid.']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(UserModel::class)->update($this->user['id'], [
            'name'         => trim((string) $this->request->getPost('name')),
            'phone'        => $this->request->getPost('phone'),
            'organization' => $this->request->getPost('organization') ?: null,
        ]);
        session()->set('name', trim((string) $this->request->getPost('name')));
        ActivityLogModel::record('profile.update', 'Memperbarui data profil');

        return redirect()->to('/profile')->with('success', 'Profil diperbarui.');
    }

    public function password(): RedirectResponse
    {
        if (! $this->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]|max_length[72]',
            'confirm_password' => 'required|matches[new_password]',
        ], ['confirm_password' => ['matches' => 'Konfirmasi password tidak sama.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $user = model(UserModel::class)->find($this->user['id']);
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }
        model(UserModel::class)->update($this->user['id'], ['password' => $this->request->getPost('new_password')]);
        ActivityLogModel::record('profile.password', 'Mengganti password');

        return redirect()->to('/profile')->with('success', 'Password berhasil diganti.');
    }
}
