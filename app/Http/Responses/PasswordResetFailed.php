<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse;

/** Says a reset link is invalid without revealing whether the address has an account. */
class PasswordResetFailed extends FailedPasswordResetResponse
{
    public function __construct(string $status)
    {
        parent::__construct($status === Password::INVALID_USER ? Password::INVALID_TOKEN : $status);
    }
}
