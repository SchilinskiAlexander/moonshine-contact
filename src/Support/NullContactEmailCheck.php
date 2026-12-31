<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Support;

use SchilinskiAlexander\MoonShineContact\Contracts\ContactEmailCheck;

final class NullContactEmailCheck implements ContactEmailCheck
{
    public function reason(string $email): ?string
    {
        return null;
    }
}
