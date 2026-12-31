<?php

declare(strict_types=1);

return [
    /*
    | Adresse des Kontaktformulars (eigene Seite).
    */
    'path' => 'kontakt',

    /*
    | Blade-Layout mit den Sektionen `title` und `content`.
    | null = Layout des Shops (moonshine-shop.layout), sonst schlichtes Plugin-Layout.
    */
    'layout' => null,

    /*
    | Empfänger der Anfragen. null = SHOP_ADMIN_EMAIL bzw. mail.from.address.
    */
    'recipient' => env('CONTACT_RECIPIENT'),

    /*
    | Optionales Feld „Bestellnummer“ anzeigen.
    */
    'order_number_field' => true,

    /*
    | Spamschutz (ohne externe Dienste):
    | - Honeypot-Feld, das Menschen nicht sehen
    | - Mindestzeit zwischen Laden und Absenden (Sekunden), Höchstalter des Formulars
    | - JavaScript-Nachweis: Feld, das erst das Skript im Browser bei Bedienung setzt
    | - maximale Anzahl Links in der Nachricht (Link-Markup wie [url=…] gilt immer als Spam)
    | - Absender-Adresse über Contracts\ContactEmailCheck (von der Anwendung gebunden)
    | - Anfragen je Minute und IP (danach 429) sowie je Tag und IP (danach Spam)
    | Erkannter Spam wird gespeichert (Status „Spam“), aber nicht gemailt.
    */
    'spam' => [
        'honeypot' => 'website',
        'min_seconds' => 3,
        'max_age_hours' => 24,
        'require_js' => true,
        'max_links' => 3,
        'per_minute' => 5,
        'per_ip_per_day' => 10,
    ],

    /*
    | Antworten aus dem Admin:
    | - bcc_shop: Kopie jeder Antwort an den Empfänger der Anfragen (für das eigene Postfach)
    | - signature: Grußformel im Antwortvorschlag; null = „Viele Grüße“ + App-Name.
    |   In der .env lassen sich Zeilenumbrüche als \n schreiben.
    | Antworten des Kunden gehen an den Empfänger der Anfragen.
    */
    'reply' => [
        'bcc_shop' => env('CONTACT_REPLY_BCC', true),
        'signature' => env('CONTACT_REPLY_SIGNATURE'),
    ],

    /*
    | Einsendungen nach so vielen Tagen löschen (php artisan model:prune).
    */
    'retention_days' => 365,
];
