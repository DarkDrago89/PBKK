<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelloWorldTest extends TestCase
{
    public function test_halaman_welcome_bawaan_laravel_tampil(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_route_closure_mengembalikan_teks_hello_world(): void
    {
        $this->get('/hello')
            ->assertOk()
            ->assertContent('Hello World');
    }

    public function test_controller_dan_view_menampilkan_hello_world(): void
    {
        $this->get('/hello-world')
            ->assertOk()
            ->assertViewIs('hello')
            ->assertViewHas('nama', 'World')
            ->assertSee('Hello');
    }

    public function test_route_parameter_menyapa_nama(): void
    {
        $this->get('/hello/Agil')
            ->assertOk()
            ->assertViewHas('nama', 'Agil')
            ->assertSee('Agil');
    }

    public function test_input_html_di_url_di_escape_oleh_blade(): void
    {
        // Parameter {nama} tidak bisa memuat "/", jadi dipakai tag pembuka saja
        $this->get('/hello/'.rawurlencode('<marquee>Agil'))
            ->assertOk()
            ->assertSee('&lt;marquee&gt;Agil', false)
            ->assertDontSee('<marquee>', false);
    }
}
