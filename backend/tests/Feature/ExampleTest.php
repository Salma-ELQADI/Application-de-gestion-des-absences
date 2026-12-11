<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_application_repond(): void
    {
        $this->get('/up')->assertStatus(200);
    }

    public function test_route_inconnue_renvoie_404(): void
    {
        $this->get('/route-inexistante')->assertStatus(404);
    }
}
