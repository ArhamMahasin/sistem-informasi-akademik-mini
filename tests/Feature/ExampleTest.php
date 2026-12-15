<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Pengunjung yang belum login diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));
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
