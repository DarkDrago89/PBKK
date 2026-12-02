<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;   // PRD §8.3: soft delete data master yang dipakai histori
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'address', 'city', 'status',
    ];

    public const STATUS_LABELS = [
        'draft'     => ['Draft', 'secondary'],
        'review'    => ['Menunggu Review', 'warning'],
        'published' => ['Tayang', 'success'],
        'archived'  => ['Diarsipkan', 'dark'],
    ];

    /**
     * Query event + kategori + organizer + ringkasan stok (harga termurah, sisa tiket).
     * Sisa = quota - reserved - sold (PRD §8.4).
     */
    public function withSummary(): self
    {
        $activeTicket = "ticket_categories.event_id = events.id AND ticket_categories.status = 'active'";

        return $this->select('events.*, event_categories.category_name, event_categories.slug AS category_slug,
                event_categories.icon AS category_icon, event_categories.color AS category_color,
                users.name AS organizer_name, users.organization AS organizer_org,
                MIN(ticket_categories.price) AS min_price,
                COALESCE(SUM(ticket_categories.quota), 0) AS total_quota,
                COALESCE(SUM(ticket_categories.sold_qty), 0) AS total_sold,
                COALESCE(SUM(ticket_categories.quota - ticket_categories.reserved_qty - ticket_categories.sold_qty), 0) AS total_available')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->join('ticket_categories', $activeTicket, 'left')
            ->groupBy('events.id');
    }

    /** Hanya event tayang yang belum lewat (untuk katalog customer). */
    public function upcomingPublished(): self
    {
        return $this->withSummary()
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }

    /** Pencarian & filter katalog (FR-017). */
    public function applyFilters(array $f): self
    {
        if (! empty($f['q'])) {
            $this->groupStart()
                ->like('events.event_name', $f['q'])
                ->orLike('events.venue', $f['q'])
                ->orLike('events.city', $f['q'])
                ->groupEnd();
        }
        if (! empty($f['category'])) {
            $this->where('event_categories.slug', $f['category']);
        }
        if (! empty($f['city'])) {
            $this->where('events.city', $f['city']);
        }
        if (! empty($f['month'])) {
            $this->like('events.event_date', $f['month'], 'after'); // format YYYY-MM
        }
        if (isset($f['price']) && $f['price'] === 'free') {
            $this->having('MIN(ticket_categories.price)', 0);
        }

        return match ($f['sort'] ?? 'date') {
            'price'   => $this->orderBy('min_price', 'ASC'),
            'popular' => $this->orderBy('total_sold', 'DESC'),
            default   => $this->orderBy('events.event_date', 'ASC')->orderBy('events.start_time', 'ASC'),
        };
    }

    /** Batasi ke event milik organizer (admin melihat semua). */
    public function ownedBy(array $user): self
    {
        if ($user['role'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        }

        return $this;
    }

    public function cities(): array
    {
        $rows = $this->db->table('events')->distinct()->select('city')
            ->where('status', 'published')->where('deleted_at', null)->orderBy('city')->get()->getResultArray();

        return array_column($rows, 'city');
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'event';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
