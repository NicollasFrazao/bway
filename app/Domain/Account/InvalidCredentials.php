<?php

declare(strict_types=1);

namespace App\Domain\Account;

use App\Domain\Shared\DomainError;

/**
 * The error of a failed sign-in.
 *
 * The same error for an unknown email and a wrong password, so the answer does not tell which
 * emails have an account.
 */
final class InvalidCredentials extends DomainError
{
    /**
     * Creates the error, without saying which of the two was wrong.
     */
    public static function create(): self
    {
        return new self('The email or the password is wrong.');
    }
}
