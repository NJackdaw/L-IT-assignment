<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller;

use App\Application\DTO\CreateOrderRequestDto;
use App\Application\UseCase\CreateOrderHandler;
use App\Application\UseCase\GetOrderHandler;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Orders')]
final class OrderController extends AbstractController
{
    #[Route('/api/orders', name: 'api_orders_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/orders',
        summary: 'Create a new order',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                example: [
                    'customer' => [
                        'email' => 'john@example.com',
                        'name' => 'John Doe',
                    ],
                    'items' => [
                        ['productCode' => 'BOOK-001', 'quantity' => 2, 'price' => 15.50],
                        ['productCode' => 'PEN-001', 'quantity' => 3, 'price' => 5.00],
                    ],
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Order created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    example: ['id' => 123, 'total' => 46.00, 'status' => 'created'],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function create(
        #[MapRequestPayload] CreateOrderRequestDto $request,
        CreateOrderHandler $handler,
    ): JsonResponse {
        $responseDto = $handler->handle($request);

        return $this->json($responseDto, Response::HTTP_CREATED);
    }

    #[Route('/api/orders/{id<\d+>}', name: 'api_orders_show', methods: ['GET'])]
    #[OA\Get(
        path: '/api/orders/{id}',
        summary: 'Get order details with customer and items',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Order details'),
            new OA\Response(response: 404, description: 'Order not found'),
        ],
    )]
    public function show(int $id, GetOrderHandler $handler): JsonResponse
    {
        return $this->json($handler->handle($id), Response::HTTP_OK);
    }
}
