<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table         = 'event_categories';
    protected $returnType    = 'array';
    protected $allowedFields = ['category_name', 'slug', 'icon', 'color', 'description'];
    protected $useTimestamps = true;

    protected $validationRules = [
        'category_name' => 'required|min_length[3]|max_length[80]|is_unique[event_categories.category_name,id,{id}]',
        'icon'          => 'required|regex_match[/^bi-[a-z0-9-]+$/]',
        'color'         => 'required|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        'description'   => 'permit_empty|max_length[255]',
    ];
    protected $validationMessages = [
        'category_name' => ['is_unique' => 'Nama kategori sudah dipakai.'],
        'icon'          => ['regex_match' => 'Ikon harus nama Bootstrap Icons, contoh: bi-mic.'],
        'color'         => ['regex_match' => 'Warna harus kode hex, contoh: #6D28D9.'],
    ];

    /** Kategori beserta jumlah event yang sudah tayang. */
    public function withEventCount(): array
    {
        return $this->select('event_categories.*, COUNT(events.id) AS event_count')
            ->join('events', "events.category_id = event_categories.id AND events.status = 'published' AND events.deleted_at IS NULL", 'left')
            ->groupBy('event_categories.id')
            ->orderBy('event_categories.id')
            ->findAll();
    }
}
