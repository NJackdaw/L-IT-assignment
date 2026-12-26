<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\EventListener;

use App\Domain\Exception\OrderNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class ApiExceptionListener
{
    public function __construct(
        #[Autowire('%kernel.environment%')]
        private string $appEnv = 'prod',
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $throwable = $event->getThrowable();

        if ($throwable instanceof OrderNotFoundException) {
            $event->setResponse(new JsonResponse([
                'error' => $throwable->getMessage(),
            ], Response::HTTP_NOT_FOUND));

            return;
        }

        $previous = $throwable->getPrevious();
        $validationException = match (true) {
            $throwable instanceof ValidationFailedException => $throwable,
            $previous instanceof ValidationFailedException => $previous,
            default => null,
        };

        if ($validationException !== null) {

            $errors = [];
            foreach ($validationException->getViolations() as $violation) {
                $errors[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => (string) $violation->getMessage(),
                ];
            }

            $event->setResponse(new JsonResponse([
                'error' => 'Validation failed',
                'violations' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

        if ($throwable instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse([
                'error' => $throwable->getMessage(),
            ], $throwable->getStatusCode()));

            return;
        }

        $event->setResponse(new JsonResponse([
            'error' => $this->appEnv === 'prod' ? 'Internal server error' : $throwable->getMessage(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR));
    }
}
