<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * /.well-known/security.txt: tells anyone who finds a security problem how to report it.
 *
 * @see https://www.rfc-editor.org/rfc/rfc9116
 */
class SecurityTxtController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'Contact: '.route('contact'),
            // The standard asks for a date after which the file shouldn't be trusted; it moves along by itself.
            'Expires: '.now()->addMonths(6)->startOfDay()->toIso8601ZuluString(),
            'Preferred-Languages: en',
            'Canonical: '.route('security.txt'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
