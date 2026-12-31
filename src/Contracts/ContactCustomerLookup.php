<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Contracts;

use MoonShine\Contracts\UI\ActionButtonContract;

/**
 * Verbindet Absender-Adressen mit Kundenkonten der Anwendung (z. B. Shop-Kunden).
 * Die Anwendung bindet eine eigene Umsetzung; ohne sie gibt es nur den Verlauf der Anfragen.
 */
interface ContactCustomerLookup
{
    /**
     * Gibt es zu der E-Mail ein Kundenkonto?
     */
    public function hasCustomer(string $email): bool;

    /**
     * Kundenkarte als HTML für das Seitenpanel, oder null ohne Kundenkonto.
     * Der Verlauf der Anfragen wird vom Plugin darunter angehängt.
     */
    public function card(string $email): ?string;

    /**
     * Knöpfe in der Kopfzeile der Kundenkarte (z. B. „Als Kunde anmelden“, „Kundenkarte öffnen“).
     *
     * @return list<ActionButtonContract>
     */
    public function cardButtons(string $email): array;
}
