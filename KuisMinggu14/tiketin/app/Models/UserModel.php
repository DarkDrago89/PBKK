<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $returnType    = 'array';
    protected $allowedFields = ['role_id', 'name', 'email', 'password', 'phone', 'organization', 'status', 'last_login_at'];
    protected $useTimestamps = true;

    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    /** Password selalu di-hash (NFR-002); field kosong saat update berarti tidak diubah. */
    protected function hashPassword(array $data): array
    {
        if (! isset($data['data']['password'])) {
            return $data;
        }
        if ($data['data']['password'] === '' || $data['data']['password'] === null) {
            unset($data['data']['password']);
        } elseif (! str_starts_with((string) $data['data']['password'], '$2y$')) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        }

        return $data;
    }

    /** Query dasar user + nama role. */
    public function withRole(): self
    {
        return $this->select('users.*, roles.role_name, roles.label AS role_label')
            ->join('roles', 'roles.id = users.role_id');
    }

    public function findByEmail(string $email): ?array
    {
        return $this->withRole()->where('users.email', strtolower(trim($email)))->first();
    }

    /** @return list<array> user dengan role tertentu (mis. daftar officer untuk penugasan). */
    public function byRole(string $role): array
    {
        return $this->withRole()->where('roles.role_name', $role)->where('users.status', 'active')
            ->orderBy('users.name')->findAll();
    }
}
