<?php

namespace App\Tests;

class ExampleTest extends TestCase
{
    public function test_root_mengarah_ke_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_tamu_di_dashboard_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
