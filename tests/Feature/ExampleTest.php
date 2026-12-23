<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_application_homepage_is_available(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_integration_api_rejects_requests_without_a_bearer_token(): void
    {
        config(['services.adhijasa_integration.token' => 'test-integration-secret']);

        $this->getJson('/api/integration/v1/catalog')->assertUnauthorized();
    }
}
