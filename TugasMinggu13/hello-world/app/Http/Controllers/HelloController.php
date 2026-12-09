<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HelloController extends Controller
{
    /**
     * GET /hello-world → menampilkan "Hello World!" lewat view Blade.
     */
    public function index(): View
    {
        return view('hello', [
            'nama' => 'World',
        ]);
    }

    /**
     * GET /hello/{nama} → menyapa nama yang dikirim lewat URL.
     */
    public function sapa(string $nama): View
    {
        return view('hello', [
            'nama' => $nama,
        ]);
    }
}
