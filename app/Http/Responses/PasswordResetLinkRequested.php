<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * The answer to "I forgot my password". It's the same whether or not the address has an account,
 * so the form can't be used to find out who is registered here.
 */
class PasswordResetLinkRequested implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $message = __('If that address has an account, a reset link is on its way. Check your spam folder if it doesn\'t arrive.');

        return $request->wantsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }
}
