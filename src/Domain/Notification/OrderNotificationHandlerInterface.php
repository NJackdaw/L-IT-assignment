<?php

declare(strict_types=1);

namespace App\Domain\Notification;

use App\Domain\Entity\Order;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.order_notification_handler')]
interface OrderNotificationHandlerInterface
{
    public function supports(Order $order): bool;

    public function notify(Order $order): void;

    public function getChannel(): string;
}
