<?php

namespace Webkul\Core\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as BaseHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends BaseHandler
{
    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        if (config('app.debug')) {
            return;
        }

        $this->handleAuthenticationException();

        $this->handleHttpException();

        $this->handleValidationException();

        $this->handleServerException();
    }

    /**
     * Handle the authentication exception.
     */
    protected function handleAuthenticationException(): void
    {
        $this->renderable(function (AuthenticationException $exception, Request $request) {
            $namespace = $request->is(config('app.admin_url').'/*') ? 'admin' : 'shop';

            if ($request->wantsJson()) {
                return response()->json(['error' => trans("{$namespace}::app.errors.401.description")], 401);
            }

            if ($namespace !== 'admin') {
                return redirect()->guest(route('shop.customer.session.index'));
            }

            return redirect()->guest(route('admin.session.create'));
        });
    }

    /**
     * Handle the http exceptions.
     */
    protected function handleHttpException(): void
    {
        $this->renderable(function (HttpException $exception, Request $request) {
            // 419 = CSRF token missing or expired (TokenMismatchException), e.g. a form left open longer than
            // the session lifetime. It used to fall through to the generic 500 page below (T-012).
            if ($exception->getStatusCode() === 419) {
                return $this->renderCsrfExpired($request);
            }

            $namespace = $request->is(config('app.admin_url').'/*') ? 'admin' : 'shop';

            $errorCode = in_array($exception->getStatusCode(), [401, 403, 404, 410, 503])
                ? $exception->getStatusCode()
                : 500;

            if ($request->wantsJson()) {
                return response()->json([
                    'error'       => trans("{$namespace}::app.errors.{$errorCode}.title"),
                    'description' => trans("{$namespace}::app.errors.{$errorCode}.description"),
                ], $errorCode);
            }

            $viewPath = "{$namespace}::errors.{$errorCode}";

            if (! view()->exists($viewPath)) {
                $viewPath = "{$namespace}::errors.index";
            }

            return response()->view($viewPath, compact('errorCode'), $errorCode);
        });
    }

    /**
     * Expired or missing CSRF token: send the user back to the form with their input and a message,
     * or return 419 for JSON requests.
     */
    protected function renderCsrfExpired(Request $request)
    {
        $message = 'Phiên làm việc đã hết hạn. Vui lòng gửi lại biểu mẫu.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 419);
        }

        // Only plain input is flashed (no uploaded files); secrets and tokens are dropped.
        $input = \Illuminate\Support\Arr::except($request->input(), [
            '_token', 'form_token', 'password', 'password_confirmation', 'current_password', 'new_password', 'cf-turnstile-response',
        ]);

        return redirect()->back()
            ->withInput($input)
            ->withErrors(['email' => $message])
            ->with('error', $message);
    }

    /**
     * Handle validation exceptions.
     */
    protected function handleValidationException(): void
    {
        $this->renderable(function (ValidationException $exception, Request $request) {
            return parent::convertValidationExceptionToResponse($exception, $request);
        });
    }

    /**
     * Handle the server exceptions.
     */
    protected function handleServerException(): void
    {
        $this->renderable(function (Throwable $throwable, Request $request) {
            // Don't catch HttpResponseException — these are intentional responses
            if ($throwable instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                return $throwable->getResponse();
            }

            // Don't catch ModelNotFoundException — render as 404
            if ($throwable instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                $namespace = $request->is(config('app.admin_url').'/*') ? 'admin' : 'shop';
                $errorCode = 404;
                $viewPath = "{$namespace}::errors.index";
                return response()->view($viewPath, compact('errorCode'), $errorCode);
            }

            $namespace = $request->is(config('app.admin_url').'/*') ? 'admin' : 'shop';

            $errorCode = 500;

            if ($request->wantsJson()) {
                return response()->json([
                    'error'       => trans("{$namespace}::app.errors.{$errorCode}.title"),
                    'description' => trans("{$namespace}::app.shop.errors.{$errorCode}.description"),
                ], $errorCode);
            }

            $viewPath = "{$namespace}::errors.{$errorCode}";

            if (! view()->exists($viewPath)) {
                $viewPath = "{$namespace}::errors.index";
            }

            return response()->view($viewPath, compact('errorCode'), $errorCode);
        });
    }
}
