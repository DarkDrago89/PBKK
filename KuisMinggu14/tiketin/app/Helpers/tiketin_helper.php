<?php

/**
 * Helper tampilan & sesi TIKETIN (di-autoload lewat Config/Autoload::$helpers).
 */

if (! function_exists('current_user')) {
    /** @return array{id:int,name:string,email:string,role:string}|null */
    function current_user(): ?array
    {
        $s = session();
        if (! $s->get('isLoggedIn')) {
            return null;
        }

        return [
            'id'    => (int) $s->get('user_id'),
            'name'  => (string) $s->get('name'),
            'email' => (string) $s->get('email'),
            'role'  => (string) $s->get('role'),
        ];
    }
}

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $n, bool $freeLabel = false): string
    {
        $n = (int) $n;
        if ($freeLabel && $n === 0) {
            return 'Gratis';
        }

        return 'Rp' . number_format($n, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia: tgl('2026-12-20') -> "Sab, 20 Des 2026". */
    function tgl(?string $date, bool $withDay = true, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts     = strtotime($date);
        $days   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $out    = ($withDay ? $days[(int) date('w', $ts)] . ', ' : '')
            . date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        return $withTime ? $out . ' ' . date('H:i', $ts) : $out;
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '-';
    }
}

if (! function_exists('status_badge')) {
    /** Badge status dari konstanta STATUS_LABELS sebuah model. */
    function status_badge(array $labels, ?string $status): string
    {
        [$label, $color] = $labels[$status] ?? [ucfirst((string) $status), 'secondary'];

        return '<span class="badge rounded-pill text-bg-' . $color . ' badge-status">' . esc($label) . '</span>';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): ?string
    {
        return $poster ? base_url('uploads/posters/' . $poster) : null;
    }
}

if (! function_exists('role_home')) {
    /** Halaman awal setelah login sesuai role. */
    function role_home(?string $role): string
    {
        return match ($role) {
            'admin', 'organizer' => '/manage',
            'officer'            => '/officer',
            'customer'           => '/customer',
            default              => '/',
        };
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'admin'     => 'Super Admin',
            'organizer' => 'Event Organizer',
            'officer'   => 'Ticket Officer',
            'customer'  => 'Customer',
            default     => '-',
        };
    }
}

if (! function_exists('active_nav')) {
    /** Kelas "active" bila URL saat ini diawali $prefix. */
    function active_nav(string $prefix, bool $exact = false): string
    {
        $path = trim(uri_string(), '/');
        $prefix = trim($prefix, '/');
        $hit = $exact ? $path === $prefix : ($path === $prefix || str_starts_with($path, $prefix . '/'));

        return $hit ? 'active' : '';
    }
}
