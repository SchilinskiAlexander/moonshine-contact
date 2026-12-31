<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Support;

use SchilinskiAlexander\MoonShineContact\Contracts\ContactCustomerLookup;

/**
 * Standard ohne Kundenkonten: es wird immer der Verlauf der Anfragen gezeigt.
 */
final class NullContactCustomerLookup implements ContactCustomerLookup
{
    public function hasCustomer(string $email): bool
    {
        return false;
    }

    public function card(string $email): ?string
    {
        return null;
    }

    public function cardButtons(string $email): array
    {
        return [];
    }
}
