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
     * Ensure cache directories exist
     */
    public function render($request, Throwable $e)
    {
        // Ensure cache directories exist before rendering error
        $cachePath = storage_path('framework/cache/data');
        if (!is_dir($cachePath)) {
            @mkdir($cachePath, 0755, true);
        }

        return parent::render($request, $e);
    }
}
