<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Pengunjung yang belum login dapat membuka landing page.
     */
    public function test_guest_can_open_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('landing.index');
    }

    /**
     * Halaman login dapat dibuka oleh pengunjung.
     */
    public function test_login_page_returns_successful_response(): void
    {
        $this->get(route('login'))
            ->assertOk();
    }
}
