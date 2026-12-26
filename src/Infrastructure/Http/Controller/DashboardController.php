<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller;

use App\Domain\Repository\NotificationLogRepositoryInterface;
use App\Domain\Repository\OrderRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(
        OrderRepositoryInterface $orderRepository,
        NotificationLogRepositoryInterface $notificationLogRepository,
    ): Response {
        return $this->render('dashboard/index.html.twig', [
            'orders' => $orderRepository->findRecent(20),
            'notifications' => $notificationLogRepository->findRecent(30),
        ]);
    }
}
