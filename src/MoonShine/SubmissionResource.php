<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\MoonShine;

use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Models\Reply;
use SchilinskiAlexander\MoonShineContact\Models\Submission;

/**
 * Kontaktanfragen: ansehen, beantworten, Status setzen, löschen. Spam ist standardmäßig ausgeblendet.
 *
 * @extends ModelResource<Submission>
 */
#[Icon('envelope')]
#[Group('moonshine-contact::contact.admin.menu', 'envelope', translatable: true)]
#[Order(75)]
class SubmissionResource extends ModelResource
{
    protected string $model = Submission::class;

    protected bool $detailInModal = true;

    protected string $column = 'subject';

    public function getTitle(): string
    {
        return self::label('admin.title');
    }

    private static function label(string $key): string
    {
        return (string) __("moonshine-contact::contact.{$key}");
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW, Action::UPDATE, Action::DELETE, Action::MASS_DELETE]);
    }

    protected function pages(): array
    {
        return [
            SubmissionIndexPage::class,
            FormPage::class,
            DetailPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        return [
            Date::make(self::label('admin.created_at'), 'created_at')->format('d.m.Y H:i')->sortable(),
            Enum::make(self::label('admin.status'), 'status')->attach(SubmissionStatus::class),
            // Name öffnet Kundenkarte bzw. Verlauf im Seitenpanel.
            Text::make(self::label('fields.name'), 'name')
                ->changePreview(function (mixed $value, Text $field): string {
                    $page = $this->getIndexPage();
                    $item = $field->getData()?->getOriginal();

                    return $page instanceof SubmissionIndexPage && $item instanceof Submission
                        ? (string) $page->personButton($item)->render()
                        : e((string) $value);
                }),
            ...$this->commonFields(),
        ];
    }

    /**
     * @return list<Field>
     */
    private function commonFields(): array
    {
        return [
            Email::make(self::label('fields.email'), 'email'),
            Text::make(self::label('fields.subject'), 'subject'),
            Text::make(self::label('fields.order_number'), 'order_number'),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            Date::make(self::label('admin.created_at'), 'created_at')->format('d.m.Y H:i'),
            Enum::make(self::label('admin.status'), 'status')->attach(SubmissionStatus::class),
            Text::make(self::label('fields.name'), 'name'),
            ...$this->commonFields(),
            Textarea::make(self::label('fields.message'), 'message'),
            Text::make(self::label('admin.spam_reason'), 'spam_reason'),
            Text::make(self::label('admin.ip'), 'ip_anonymized'),
            Date::make(self::label('admin.mailed_at'), 'mailed_at')->format('d.m.Y H:i'),
            Preview::make(self::label('admin.replies'), 'replies_log')
                ->changeFill(static fn (mixed $item): string => $item instanceof Submission ? self::repliesLog($item) : '')
                ->changePreview(static fn (mixed $value): string => (string) $value),
        ];
    }

    /**
     * Bisherige Antworten als HTML (Inhalte escapt).
     */
    private static function repliesLog(Submission $submission): string
    {
        if ($submission->replies->isEmpty()) {
            return e(self::label('admin.no_replies'));
        }

        return $submission->replies
            ->map(static fn (Reply $reply): string => '<div style="margin-bottom:1rem">'
                .'<strong>'.e($reply->created_at->format('d.m.Y H:i')).' · '.e($reply->subject).'</strong>'
                .($reply->sent_by !== null ? ' <small>('.e($reply->sent_by).')</small>' : '')
                .'<div style="white-space:pre-line;margin-top:.25rem">'.e($reply->message).'</div>'
                .'</div>')
            ->implode('');
    }

    /**
     * Bearbeiten: nur den Status (Inhalt der Anfrage bleibt unverändert).
     */
    protected function formFields(): iterable
    {
        return [
            Enum::make(self::label('admin.status'), 'status')->attach(SubmissionStatus::class)->required(),
        ];
    }

    protected function search(): array
    {
        return ['name', 'email', 'subject', 'order_number', 'message'];
    }
}
