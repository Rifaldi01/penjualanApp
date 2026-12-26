<?php

namespace Tests\Feature;

use Tests\TestCase;

class RentalIntegrationApiTest extends TestCase
{
    public function test_integration_api_rejects_requests_without_shared_secret(): void
    {
        config(['services.rental_integration.shared_secret' => 'test-secret']);

        $this->getJson('/api/integration/v1/catalog')->assertUnauthorized();
        $this->postJson('/api/integration/v1/transfers', [])->assertUnauthorized();
    }

    public function test_transfer_api_validates_payload_after_authentication(): void
    {
        config(['services.rental_integration.shared_secret' => 'test-secret']);

        $this->withHeader('X-Integration-Key', 'test-secret')
            ->postJson('/api/integration/v1/transfers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['transfer_uuid', 'requester_system', 'provider_system', 'lines']);
    }

    public function test_integration_api_rejects_invalid_shared_secret(): void
    {
        config(['services.rental_integration.shared_secret' => 'expected-secret']);

        $this->withHeader('X-Integration-Key', 'wrong-secret')
            ->getJson('/api/integration/v1/catalog')
            ->assertUnauthorized();
    }
}
