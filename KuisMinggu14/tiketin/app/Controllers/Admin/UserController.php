<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Kelola pengguna & role (FR-005, FR-007). */
class UserController extends BaseController
{
    public function index(): string
    {
        $role = (string) $this->request->getGet('role');
        $q    = trim((string) $this->request->getGet('q'));

        $model = model(UserModel::class)->withRole();
        if ($role !== '') {
            $model->where('roles.role_name', $role);
        }
        if ($q !== '') {
            $model->groupStart()->like('users.name', $q)->orLike('users.email', $q)->groupEnd();
        }

        return view('admin/users/index', [
            'title' => 'Kelola Pengguna',
            'users' => $model->orderBy('users.id', 'DESC')->paginate(15),
            'pager' => model(UserModel::class)->pager,
            'roles' => model(RoleModel::class)->findAll(),
            'role'  => $role,
            'q'     => $q,
            'counts' => array_column(
                db_connect()->table('users')->select('roles.role_name, COUNT(*) AS n')->join('roles', 'roles.id = users.role_id')
                    ->groupBy('roles.role_name')->get()->getResultArray(),
                'n',
                'role_name',
            ),
        ]);
    }

    public function new(): string
    {
        return view('admin/users/form', ['title' => 'Tambah Pengguna', 'u' => null, 'roles' => model(RoleModel::class)->findAll()]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->rules(null))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->collect();
        $id   = model(UserModel::class)->insert($data + ['password' => $this->request->getPost('password')]);
        ActivityLogModel::record('user.create', "Membuat akun {$data['email']} (role #{$data['role_id']})");

        return redirect()->to('/admin/users')->with('success', "Akun {$data['name']} dibuat.");
    }

    public function edit(int $id): string
    {
        $u = model(UserModel::class)->withRole()->find($id) ?? $this->notFound('Pengguna tidak ditemukan.');

        return view('admin/users/form', ['title' => 'Edit Pengguna', 'u' => $u, 'roles' => model(RoleModel::class)->findAll()]);
    }

    public function update(int $id): RedirectResponse
    {
        model(UserModel::class)->find($id) ?? $this->notFound('Pengguna tidak ditemukan.');
        if (! $this->validate($this->rules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->collect();
        if ($id === $this->user['id']) {
            unset($data['role_id'], $data['status']); // admin tidak bisa menurunkan/menonaktifkan dirinya sendiri
        }
        if ($this->request->getPost('password')) {
            $data['password'] = $this->request->getPost('password');
        }
        model(UserModel::class)->update($id, $data);
        ActivityLogModel::record('user.update', "Mengubah akun {$data['email']}");

        return redirect()->to('/admin/users')->with('success', 'Data pengguna diperbarui.');
    }

    /** FR-007: aktifkan / nonaktifkan akun. */
    public function toggle(int $id): RedirectResponse
    {
        $u = model(UserModel::class)->find($id) ?? $this->notFound('Pengguna tidak ditemukan.');
        if ($id === $this->user['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        model(UserModel::class)->update($id, ['status' => $new]);
        ActivityLogModel::record('user.status', "Akun {$u['email']} " . ($new === 'active' ? 'diaktifkan' : 'dinonaktifkan'));

        return redirect()->back()->with('success', "Akun {$u['name']} " . ($new === 'active' ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function rules(?int $id): array
    {
        return [
            'name'     => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.email,id,' . ($id ?? 0) . ']'],
            'role_id'  => ['label' => 'Role', 'rules' => 'required|is_not_unique[roles.id]'],
            'phone'    => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^(\+62|0)8[0-9]{7,12}$/]'],
            'status'   => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
            'password' => ($id ? 'permit_empty' : 'required') . '|min_length[8]|max_length[72]',
        ];
    }

    private function collect(): array
    {
        $p = $this->request->getPost();

        return [
            'name'         => trim($p['name']),
            'email'        => strtolower(trim($p['email'])),
            'role_id'      => (int) $p['role_id'],
            'phone'        => $p['phone'] ?: null,
            'organization' => trim($p['organization'] ?? '') ?: null,
            'status'       => $p['status'],
        ];
    }
}
