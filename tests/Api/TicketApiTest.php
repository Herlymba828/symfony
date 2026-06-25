<?php

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TicketApiTest extends WebTestCase
{
    public function testAuthenticateAndListTickets(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/authenticate', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'email' => 'user@symphony.com',
            'password' => 'user123',
        ]));

        $this->assertResponseIsSuccessful();
        $auth = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $auth);

        $client->request('GET', '/api/tickets', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $auth['token'],
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        $this->assertNotEmpty($payload);
    }

    public function testCreateTicketViaApiPlatform(): void
    {
        $client = static::createClient();
        $token = $this->getToken($client, 'user@symphony.com', 'user123');

        $client->request('POST', '/api/tickets', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], json_encode([
            'title' => 'Test API Platform ticket',
            'description' => 'Description suffisamment longue pour validation.',
            'priority' => 'HIGH',
        ]));

        $this->assertResponseStatusCodeSame(201);
        $payload = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('OPEN', $payload['status'] ?? null);
        $this->assertStringStartsWith('TKT-', $payload['reference'] ?? '');
    }

    private function getToken($client, string $email, string $password): string
    {
        $client->request('POST', '/api/authenticate', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'email' => $email,
            'password' => $password,
        ]));

        $auth = json_decode($client->getResponse()->getContent(), true);

        return $auth['token'];
    }
}
