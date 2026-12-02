<?php

namespace App\Exceptions;

use App\Mail\ExceptionOccured;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;
use Throwable;

/**
 * Exception reporting helpers. The handler itself is configured in
 * bootstrap/app.php (withExceptions).
 */
class Handler
{
    /**
     * Email the exception to the configured address on the demo server.
     */
    public static function notify(Throwable $exception): void
    {
        if (config('app.env') != 'demo') {
            return;
        }

        try {
            $html = (new HtmlErrorRenderer(true))->render($exception)->getAsString();

            $email = env('MAIL_USERNAME');
            if (!empty($email)) {
                Mail::to($email)->send(new ExceptionOccured($html));
            }
        } catch (Throwable $ex) {
            // Never let error reporting break the request.
        }
    }
}
