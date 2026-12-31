<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\MoonShine;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Contracts\UI\ModalContract;
use MoonShine\Contracts\UI\OffCanvasContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\QueryTags\QueryTag;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Modal;
use MoonShine\UI\Components\OffCanvas;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineContact\Contracts\ContactCustomerLookup;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Http\Controllers\ContactController;
use SchilinskiAlexander\MoonShineContact\Models\Submission;
use SchilinskiAlexander\MoonShineContact\Support\SubmissionReplier;
use Throwable;

/**
 * Liste der Anfragen mit Filtern (Neu, Alle ohne Spam, Spam) und „Antworten“ je Zeile.
 *
 * @extends IndexPage<SubmissionResource>
 */
class SubmissionIndexPage extends IndexPage
{
    /**
     * @return list<\MoonShine\Crud\QueryTags\QueryTag>
     */
    protected function queryTags(): array
    {
        $t = static fn (string $key): string => (string) __("moonshine-contact::contact.{$key}");

        return [
            QueryTag::make($t('status.new'), static fn (Builder $query): Builder => $query->where('status', SubmissionStatus::New)),
            QueryTag::make($t('admin.without_spam'), static fn (Builder $query): Builder => $query->where('status', '!=', SubmissionStatus::Spam))->default(),
            QueryTag::make($t('status.spam'), static fn (Builder $query): Builder => $query->where('status', SubmissionStatus::Spam)),
        ];
    }

    /**
     * Kundenkarten-Adressen je E-Mail (eine Abfrage pro Adresse und Seitenaufruf).
     *
     * @var array<string, bool>
     */
    private array $customers = [];

    /**
     * Name als Link: öffnet seitlich die Kundenkarte (falls Kundenkonto) oder den Verlauf der Anfragen.
     * Der Inhalt wird erst beim Öffnen geladen.
     */
    public function personButton(Submission $submission): ActionButtonContract
    {
        $t = static fn (string $key, array $replace = []): string => (string) __("moonshine-contact::contact.admin.{$key}", $replace);
        $isCustomer = $this->isCustomer($submission->email);

        $url = $this->getCore()->getRouter()->getEndpoints()->method(
            method: 'person',
            params: ['resourceItem' => $submission->getKey()],
            page: $this,
        );

        // Kopfzeile bleibt beim Scrollen sichtbar: dort Titel und Knöpfe der Kundenkarte.
        $title = e($isCustomer ? $t('customer_card', ['name' => $submission->name]) : $t('history', ['name' => $submission->name]));

        if ($isCustomer) {
            $buttons = array_map(
                static fn (ActionButtonContract $button): string => (string) $button->render(),
                app(ContactCustomerLookup::class)->cardButtons($submission->email),
            );
            $title = '<span style="display:flex;flex-wrap:wrap;align-items:center;gap:.75rem">'.$title.' '.implode(' ', $buttons).'</span>';
        }

        return ActionButton::make($submission->name, $url)
            ->async()
            ->inOffCanvas(
                title: $title,
                content: '',
                name: 'contact-person-'.$submission->getKey(),
                builder: static fn (OffCanvasContract $offCanvas): OffCanvasContract => $offCanvas instanceof OffCanvas ? $offCanvas->wide()->unescapeTitle() : $offCanvas,
            )
            ->rawMode()
            ->withoutLoading()
            ->customAttributes([
                'class' => 'font-semibold underline decoration-dotted underline-offset-4 cursor-pointer',
                'title' => $t('person'),
            ]);
    }

    private function isCustomer(string $email): bool
    {
        $email = mb_strtolower(trim($email));

        return $this->customers[$email] ??= $email !== '' && app(ContactCustomerLookup::class)->hasCustomer($email);
    }

    /**
     * Inhalt des Seitenpanels: Kundenkarte der Anwendung (falls Kundenkonto) und darunter
     * der Verlauf aller Anfragen dieser Adresse (ohne Spam) mit Antworten.
     */
    #[AsyncMethod]
    public function person(ContactCustomerLookup $lookup): string
    {
        $item = $this->getResourceOrFail()->getItem();

        if (! $item instanceof Submission) {
            abort(404);
        }

        $submissions = Submission::query()
            ->where('email', $item->email)
            ->where(static fn (Builder $query): Builder => $query->where('status', '!=', SubmissionStatus::Spam)->orWhere('id', $item->id))
            ->with('replies')
            ->latest('id')
            ->get();

        $card = $lookup->card($item->email);

        return $card.view('moonshine-contact::admin.history', [
            'name' => $item->name,
            'email' => $item->email,
            'submissions' => $submissions,
            'isCustomer' => $card !== null,
        ])->render();
    }

    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend($this->replyButton());
    }

    /**
     * Modal mit Betreff, Antworttext (vorbelegt mit Anrede und Gruß) und der Originalnachricht.
     */
    private function replyButton(): ActionButtonContract
    {
        $t = static fn (string $key, array $replace = []): string => (string) __("moonshine-contact::contact.admin.{$key}", $replace);

        return ActionButton::make($t('reply'))
            ->method('reply')
            ->withConfirm(
                title: static fn (mixed $item): string => $item instanceof Submission ? $t('reply_to', ['email' => $item->email]) : $t('reply'),
                content: static fn (): string => $t('reply_hint', ['shop' => ContactController::recipient() ?? '–']),
                fields: static fn (mixed $item): array => $item instanceof Submission ? [
                    Text::make($t('reply_subject'), 'subject')->default($item->replySubject())->required(),
                    Textarea::make($t('reply_message'), 'message')
                        ->default(SubmissionReplier::draft($item))
                        ->customAttributes(['rows' => 12])
                        ->required(),
                    Textarea::make($t('reply_original', ['name' => $item->name]), 'original')
                        ->default($item->message)
                        ->customAttributes(['rows' => 6])
                        ->readonly(),
                ] : [],
                formBuilder: static fn (FormBuilderContract $form): FormBuilderContract => $form->submit(
                    button: ActionButton::make($t('reply_send'))->primary()->icon('paper-airplane'),
                ),
                modalBuilder: static fn (ModalContract $modal): ModalContract => $modal instanceof Modal ? $modal->wide() : $modal,
            )
            ->canSee(static fn (mixed $item): bool => $item instanceof Submission && ! $item->isSpam())
            ->customAttributes(['title' => $t('reply')])
            ->primary()
            ->icon('paper-airplane');
    }

    #[AsyncMethod]
    public function reply(Request $request, SubmissionReplier $replier): JsonResponse
    {
        $item = $this->getResourceOrFail()->getItem();

        if (! $item instanceof Submission) {
            abort(404);
        }

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:20000'],
        ]);

        if (trim($data['message']) === trim(SubmissionReplier::draft($item))) {
            throw ValidationException::withMessages(['message' => __('validation.required', ['attribute' => __('moonshine-contact::contact.admin.reply_message')])]);
        }

        $user = auth('moonshine')->user();

        try {
            $replier->reply($item, $data['subject'], $data['message'], $user?->getAttribute('name') ?? $user?->getAttribute('email'));
        } catch (Throwable $e) {
            report($e);

            return (new JsonResponse)->toast(__('moonshine-contact::contact.admin.reply_failed', ['error' => $e->getMessage()]), ToastType::ERROR);
        }

        toast(__('moonshine-contact::contact.admin.reply_sent', ['email' => $item->email]), ToastType::SUCCESS);

        return (new JsonResponse)->redirect((string) $request->headers->get('referer', $this->getResourceOrFail()->getIndexPageUrl()));
    }
}
