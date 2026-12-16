<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_root_returns_api_status_json(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'ok');
    }
}
