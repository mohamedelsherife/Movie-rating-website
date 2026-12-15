<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_home_page_is_the_public_homepage(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }
}
