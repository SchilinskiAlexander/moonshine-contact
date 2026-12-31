# moonshine-contact

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Contact form with spam protection, email delivery and submissions in the admin for [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-contact: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-contact/main/docs/images/contact.png)

## Features

- Form at `/kontakt`: name, email, subject, order number (optional), message, privacy consent.
  Subject and order number can be prefilled: `/kontakt?betreff=…&bestellung=1234`.
- Logged-in customers: name and email are prefilled.
- Email to the shop (queued); “Reply” goes directly to the sender.
- **Spam protection without external services** (no reCAPTCHA, no consent required):
  honeypot field, encrypted timestamp (minimum time 3 s, at most 24 h), JavaScript proof (the field is only set once the form is used in the browser),
  link limit and link markup (`[url=…]`, `<a href`), check of the sender address via `Contracts\ContactEmailCheck`
  (default: all allowed; the application binds its own check, e.g. against disposable mailboxes),
  5 requests per minute (then 429) and 10 per day and IP.
  Spam is stored with its reason but not emailed; the sender sees the same success message.
  Reasons: `honeypot`, `timestamp`, `too_fast`, `expired`, `no_js`, `links`, `email`, `rate_limit`.
  Without JavaScript, the form shows the recipient address for a direct email.
- Admin (Contact → Contact requests): filters New / All without spam / Spam, detail view, set the status (New, Read, Answered, Spam), delete.
- **Replying from the admin**: the “Reply” button of each request opens a form with subject (“Re: …”), reply text
  (prefilled with greeting and sign-off) and the original message. The email is sent immediately (not via the queue),
  in the application's mail design and in the sender's language, with the original message quoted.
  Reply-To is the recipient of the requests, and a BCC copy goes there. The request is then set to “Answered”,
  and the replies are shown in the detail view (table `contact_replies`, deleted together with the request).
  If sending fails, nothing is stored.
- **Name in the list** opens a side panel: history of all requests from this address (without spam) with replies.
  If there is a customer account, the panel shows the application's customer card above it and buttons in the header.
  For this, the application binds `Contracts\ContactCustomerLookup` (`hasCustomer`, `card` as HTML, `cardButtons`);
  default without a binding: only the history.
- Data minimisation: IP truncated, submissions are deleted after 365 days (`model:prune`).

## Installation

```bash
composer require schilinskialexander/moonshine-contact
php artisan migrate
```

`.env` (optional, otherwise `SHOP_ADMIN_EMAIL` or `MAIL_FROM_ADDRESS`):

```
CONTACT_RECIPIENT=info@example.com
```

The form can also be embedded in your own pages: `@include('moonshine-contact::form')`.

To delete old submissions, `model:prune` must be scheduled:

```php
Schedule::command('model:prune')->daily();
```

## Configuration

```bash
php artisan vendor:publish --tag=moonshine-contact-config
php artisan vendor:publish --tag=moonshine-contact-lang
php artisan vendor:publish --tag=moonshine-contact-views
```

| Key | Default | Meaning |
|---|---|---|
| `path` | `kontakt` | Address of the form |
| `layout` | `null` | Blade layout; `null` = shop layout |
| `recipient` | `CONTACT_RECIPIENT` | Recipient of the requests |
| `order_number_field` | `true` | Show the “Order number” field |
| `reply.bcc_shop` | `CONTACT_REPLY_BCC` (`true`) | Copy of every reply to the recipient of the requests |
| `reply.signature` | `CONTACT_REPLY_SIGNATURE` (`null`) | Sign-off in the suggested reply (`\n` for a line break); `null` = “Best regards” + app name |
| `spam.*` | see file | Honeypot name, timings, JavaScript proof, link limit, requests per minute and per day |
| `retention_days` | `365` | Retention of submissions |

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm) | Customer relationships: customer record, notes, timeline, tags, segments and tasks | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
