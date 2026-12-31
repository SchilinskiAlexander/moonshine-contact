<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Enums;

enum SubmissionStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Answered = 'answered';
    case Spam = 'spam';

    public function toString(): string
    {
        return (string) __('moonshine-contact::contact.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Read => 'gray',
            self::Answered => 'success',
            self::Spam => 'error',
        };
    }
}
