<?php

namespace App\Services;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis yang pesannya aman ditampilkan ke pengguna
 * (stok habis, booking kedaluwarsa, dsb). Error teknis tetap memakai exception biasa.
 */
class BusinessException extends RuntimeException
{
}
