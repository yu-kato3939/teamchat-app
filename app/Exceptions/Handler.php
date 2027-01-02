<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * 404 は理由によらず1つにする（permissions-api.md「判定の順番」）。
     * そのままだと、JSON を求められたときに例外の文がそのまま返り、
     * 存在しない番号（モデル名と番号が出る）と、見られないチャンネルが区別できてしまう。
     */
    protected function prepareException(Throwable $e): Throwable
    {
        $e = parent::prepareException($e);

        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 404) {
            return new NotFoundHttpException('Not Found', $e);
        }

        return $e;
    }
}
