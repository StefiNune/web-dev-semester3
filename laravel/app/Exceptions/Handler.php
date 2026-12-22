<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is('api', 'api/*') || parent::shouldReturnJson($request, $e);
    }

    protected function prepareJsonResponse($request, Throwable $e)
    {
        if (! $request->is('api', 'api/*')) {
            return parent::prepareJsonResponse($request, $e);
        }

        $status = $this->isHttpException($e) ? $e->getStatusCode() : 500;
        $message = match ($status) {
            404 => 'Ресурс не найден.',
            405 => 'Метод не поддерживается.',
            default => $status >= 500 ? 'Ошибка сервера.' : $e->getMessage(),
        };

        return response()->json(['message' => $message], $status,
            $this->isHttpException($e) ? $e->getHeaders() : []);
    }

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
