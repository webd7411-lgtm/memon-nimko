<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    //  public function render($request, Throwable $exception)
    // {
    //     if ($this->isHttpException($exception)) {
    //         $code = $exception->getStatusCode();
    //         return response()->view('errors.custom', ['code' => $code], $code);
    //     }

    //     return response()->view('errors.custom', ['code' => 500], 500);
    // }
    
    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Your session has expired. Please refresh and try again.',
                    ], 419);
                }

                if ($request->is('login')) {
                    return redirect()->route('login')
                        ->withInput($request->except('password', '_token'))
                        ->with('warning', 'Session expired. Please sign in again.');
                }

                return redirect()->back()
                    ->withInput($request->except('password', '_token'))
                    ->with('error', 'Page expired due to inactivity. Please try again.');
            }
        });
    }
}
