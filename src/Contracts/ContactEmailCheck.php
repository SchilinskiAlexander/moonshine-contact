<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Contracts;

/**
 * Prüft die Absender-Adresse einer Kontaktanfrage (z. B. Wegwerf-Postfächer).
 * Die Anwendung kann eine eigene Prüfung binden; Standard: alle Adressen erlaubt.
 */
interface ContactEmailCheck
{
    /**
     * Grund, die Anfrage als Spam abzulegen, sonst null.
     */
    public function reason(string $email): ?string;
}
