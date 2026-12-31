# moonshine-contact

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Kontaktformular mit Spamschutz, Mailversand und Einsendungen im Admin für [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-contact: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-contact/main/docs/images/contact.png)

## Funktionen

- Formular unter `/kontakt`: Name, E-Mail, Betreff, Bestellnummer (optional), Nachricht, Datenschutz-Einwilligung.
  Betreff und Bestellnummer lassen sich vorbelegen: `/kontakt?betreff=…&bestellung=1234`.
- Angemeldete Kunden: Name und E-Mail sind vorausgefüllt.
- Mail an den Shop (in der Queue); „Antworten“ geht direkt an den Absender.
- **Spamschutz ohne externe Dienste** (kein reCAPTCHA, keine Einwilligung nötig):
  Honeypot-Feld, verschlüsselter Zeitstempel (Mindestzeit 3 s, höchstens 24 h), JavaScript-Nachweis (Feld wird erst bei Bedienung im Browser gesetzt),
  Link-Limit und Link-Markup (`[url=…]`, `<a href`), Prüfung der Absender-Adresse über `Contracts\ContactEmailCheck`
  (Standard: alle erlaubt; die Anwendung bindet eine eigene Prüfung, z. B. gegen Wegwerf-Postfächer),
  5 Anfragen je Minute (danach 429) und 10 je Tag und IP.
  Spam wird mit Grund gespeichert, aber nicht gemailt; der Absender sieht dieselbe Erfolgsmeldung.
  Gründe: `honeypot`, `timestamp`, `too_fast`, `expired`, `no_js`, `links`, `email`, `rate_limit`.
  Ohne JavaScript nennt das Formular die Empfänger-Adresse für eine direkte Mail.
- Admin (Kontakt → Kontaktanfragen): Filter Neu / Alle ohne Spam / Spam, Detailansicht, Status setzen (Neu, Gelesen, Beantwortet, Spam), löschen.
- **Antworten aus dem Admin**: Knopf „Antworten“ je Anfrage öffnet ein Formular mit Betreff („Re: …“), Antworttext
  (vorbelegt mit Anrede und Grußformel) und der Originalnachricht. Die Mail geht sofort raus (nicht über die Queue),
  im Mail-Design der Anwendung und in der Sprache des Absenders, mit zitierter Originalnachricht.
  Reply-To ist der Empfänger der Anfragen, eine Kopie geht per BCC dorthin. Danach steht die Anfrage auf „Beantwortet“,
  die Antworten sind in der Detailansicht zu sehen (Tabelle `contact_replies`, wird mit der Anfrage gelöscht).
  Schlägt der Versand fehl, wird nichts gespeichert.
- **Name in der Liste** öffnet ein Seitenpanel: Verlauf aller Anfragen dieser Adresse (ohne Spam) mit Antworten.
  Gibt es ein Kundenkonto, zeigt das Panel darüber die Kundenkarte der Anwendung und Knöpfe in der Kopfzeile.
  Dafür bindet die Anwendung `Contracts\ContactCustomerLookup` (`hasCustomer`, `card` als HTML, `cardButtons`);
  Standard ohne Bindung: nur der Verlauf.
- Datensparsam: IP gekürzt, Einsendungen werden nach 365 Tagen gelöscht (`model:prune`).

## Installation

```bash
composer require schilinskialexander/moonshine-contact
php artisan migrate
```

`.env` (optional, sonst `SHOP_ADMIN_EMAIL` bzw. `MAIL_FROM_ADDRESS`):

```
CONTACT_RECIPIENT=info@example.com
```

Das Formular lässt sich auch in eigene Seiten einbinden: `@include('moonshine-contact::form')`.

Für das Löschen alter Einsendungen muss `model:prune` geplant sein:

```php
Schedule::command('model:prune')->daily();
```

## Konfiguration

```bash
php artisan vendor:publish --tag=moonshine-contact-config
php artisan vendor:publish --tag=moonshine-contact-lang
php artisan vendor:publish --tag=moonshine-contact-views
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `path` | `kontakt` | Adresse des Formulars |
| `layout` | `null` | Blade-Layout; `null` = Shop-Layout |
| `recipient` | `CONTACT_RECIPIENT` | Empfänger der Anfragen |
| `order_number_field` | `true` | Feld „Bestellnummer“ anzeigen |
| `reply.bcc_shop` | `CONTACT_REPLY_BCC` (`true`) | Kopie jeder Antwort an den Empfänger der Anfragen |
| `reply.signature` | `CONTACT_REPLY_SIGNATURE` (`null`) | Grußformel im Antwortvorschlag (`\n` für Zeilenumbruch); `null` = „Viele Grüße“ + App-Name |
| `spam.*` | siehe Datei | Honeypot-Name, Zeiten, JavaScript-Nachweis, Link-Limit, Anfragen je Minute und je Tag |
| `retention_days` | `365` | Aufbewahrung der Einsendungen |

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.de.md) | Kundenakte, Notizen, Verlauf, Segmente und Aufgaben | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
