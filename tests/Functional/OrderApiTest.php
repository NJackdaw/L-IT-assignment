<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Entity\Customer;
use App\Domain\Entity\NotificationLog;
use App\Domain\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager = $em;

        $this->entityManager->createQuery('DELETE FROM App\Domain\Entity\NotificationLog')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Domain\Entity\OrderItem')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Domain\Entity\Order')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Domain\Entity\Customer')->execute();
    }

    public function testCreateOrderAndReuseExistingCustomer(): void
    {
        $payload = [
            'customer' => [
                'email' => 'john@example.com',
                'name' => 'John Doe',
            ],
            'items' => [
                ['productCode' => 'BOOK-001', 'quantity' => 2, 'price' => 15.50],
                ['productCode' => 'PEN-001', 'quantity' => 3, 'price' => 5.00],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(201);
        /** @var array{id: int, total: float|int, status: string} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('id', $data);
        self::assertEquals(46.0, $data['total']);
        self::assertSame('created', $data['status']);

        // Second order with same email should reuse existing Customer
        $this->client->request(
            'POST',
            '/api/orders',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $customers = $this->entityManager->getRepository(Customer::class)->findAll();
        $orders = $this->entityManager->getRepository(Order::class)->findAll();
        $logs = $this->entityManager->getRepository(NotificationLog::class)->findAll();

        self::assertCount(1, $customers);
        self::assertCount(2, $orders);
        self::assertCount(4, $logs); // 2 handlers (email + webhook) per order

        $this->client->request('GET', '/api/orders/'.$data['id']);
        self::assertResponseStatusCodeSame(200);
        /** @var array{id: int, customer: array{email: string}, items: list<mixed>} $details */
        $details = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($data['id'], $details['id']);
        self::assertSame('john@example.com', $details['customer']['email']);
        self::assertCount(2, $details['items']);
    }

    public function testValidationErrorsReturn422AndPersistNothing(): void
    {
        $invalidPayload = [
            'customer' => [
                'email' => 'not-an-email',
                'name' => '',
            ],
            'items' => [],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($invalidPayload, JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
        self::assertCount(0, $this->entityManager->getRepository(Customer::class)->findAll());
        self::assertCount(0, $this->entityManager->getRepository(Order::class)->findAll());
    }

    public function testGetNonExistentOrderReturns404(): void
    {
        $this->client->request('GET', '/api/orders/999999');
        self::assertResponseStatusCodeSame(404);
    }
}
