<?php

declare(strict_types=1);

namespace App\Application\Account;

use App\Domain\Account\AccountNotFound;
use App\Domain\Account\AccountRepository;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\UserId;

/**
 * The use case behind the `manage-stores` gate, which says whether an account may create and change
 * stores.
 */
final readonly class AuthoriseStoreManagement
{
    /**
     * Takes the accounts.
     */
    public function __construct(private AccountRepository $accounts) {}

    /**
     * Tells whether the account is an administrator.
     *
     * @throws AccountNotFound when no account has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     */
    public function handle(UserId $id): bool
    {
        return $this->accounts->get($id)->canManageStores();
    }
}
