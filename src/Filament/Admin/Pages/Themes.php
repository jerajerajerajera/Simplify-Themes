<?php

declare(strict_types=1);

namespace Simplify\Themes\Filament\Admin\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Simplify\Themes\Support\Colour;
use Simplify\Themes\Support\Files;
use Simplify\Themes\Support\Fonts;
use Simplify\Themes\Support\Head;
use Simplify\Themes\Support\Presets;
use Simplify\Themes\Support\StatusPage;
use Simplify\Themes\Support\Store;
use Simplify\Themes\Support\Theme;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin › Simplify › Themes. The home screen says which themes are in use now and lists the panel's own themes and the
 * built-in ones as cards; a click selects a theme (the live preview shows it, with Open, "Use for…" and Duplicate), Open
 * opens that one theme in the editor: its name, tabs (Colours, Background, Fonts, Shapes, Server cards), the same live
 * preview and Save. New theme makes a draft and opens the wizard (from a template or fresh, the basics, a name); the
 * draft becomes a theme when the wizard is finished or skipped. Nothing in a theme saves by itself (P-38): the page
 * carries data-simplify-unsaved on `data`. Simplify's own look (id 0) and the themes in Presets::BUILT_IN are built in:
 * used and copied, never changed. Root admins only. With Simplify it opens inside Simplify's Admin page.
 */
final class Themes extends Page
{
    private const T = 'simplify-themes::themes.';

    /** For the one request after Save changed this admin's look: the theme that was open. */
    public const AGAIN = 'simplify-themes-again';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-palette';

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'simplify-themes';

    protected string $view = 'simplify-themes::themes';

    /** The theme that is selected on the home screen, opened in the editor or made in the wizard: 0 is Simplify's own look. */
    public ?int $themeId = null;

    public bool $editing = false;

    /** The New theme wizard is open, on the draft in $themeId. */
    public bool $wizard = false;

    /** What the wizard's draft started from: a theme's id, 0 for Simplify's own look, -1 for fresh. */
    public int $from = -1;

    /**
     * What the page holds: name, theme, pick, status, and use (who this theme is for: me, admins, everyone). The browser
     * can send anything here; it is compared for "Changes made" and only Save stores it.
     *
     * @var array<string, mixed>
     */
    public array $data = ['name' => '', 'theme' => [], 'pick' => false, 'status' => false, 'use' => ['me' => false, 'admins' => false, 'everyone' => false]];

    public static function canAccess(): bool
    {
        return (bool) user()?->isRootAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __(self::T.'title');
    }

    /** In the Simplify group of Pelican's menu, with the other Simplify add-ons (Simplify's ADDONS.md, "Admin menu"). */
    public static function getNavigationGroup(): string
    {
        return 'Simplify';
    }

    public function getTitle(): string
    {
        return $this->wizard ? __(self::T.'new') : ($this->editing ? (string) $this->data['name'] : __(self::T.'title'));
    }

    public function getSubheading(): string
    {
        // A built-in theme says so in the notice above the editor (TH-B23), not here as well.
        return __(self::T.'subtitle');
    }

    public function mount(): void
    {
        Store::addReadyMade();
        Store::addBuiltIn();
        $this->overview();
        // After a Save that changed what this admin sees, the page came back in the new look (TH-B34): the theme that
        // was open is open again.
        $again = session(self::AGAIN);
        if (is_int($again) && Store::find($again) !== null && ! $this->isDraft($again)) {
            $this->edit($again);
        }
    }

    /** The home screen, with a theme selected: the one that was open, or else the one this admin sees. */
    private function overview(): void
    {
        $this->editing = $this->wizard = false;
        $id = $this->themeId;
        $this->load($id !== null && ($id === 0 || Store::find($id) !== null) ? $id : Store::activeId(user()));
    }

    /** A click on a theme card: the live preview shows it, nothing is opened or changed. */
    public function select(int $id): void
    {
        if (($id === 0 || Store::find($id) !== null) && ! $this->saveFirst()) {
            $this->editing = $this->wizard = false;
            $this->load($id);
        }
    }

    private function load(int $id): void
    {
        $theme = $id === 0 ? null : Store::find($id);
        $this->themeId = $theme['id'] ?? 0;
        $this->data = ['name' => $theme['name'] ?? 'Simplify', 'theme' => $theme['data'] ?? Presets::simplify(), 'pick' => Store::settings()['pick'], 'status' => Store::settings()['status'], 'use' => $this->storedUse($this->themeId)];
        $this->resetErrorBag();
        // The editor compares against what was opened, for its own "Changes made" bar without Simplify.
        $this->dispatch('simplify-themes-opened');
    }

    /** Open: the theme in the editor (a draft in the wizard), unless there are changes to save or discard first. */
    public function edit(int $id): void
    {
        if ($this->saveFirst()) {
            return;
        }
        $this->load($id);
        $this->wizard = $this->isDraft($id);
        $this->editing = ! $this->wizard;
        if ($this->wizard) {
            $this->from = -1;
            $this->dispatch('simplify-themes-wizard', keep: false);
        }
    }

    /** "All themes": back to the home screen, unless there are changes to save or discard first. A draft waits there. */
    public function back(): void
    {
        if ($this->wizard || ! $this->saveFirst()) {
            $this->overview();
        }
    }

    public function isDraft(?int $id = null): bool
    {
        return Store::find($id ?? $this->themeId)['draft'] ?? false;
    }

    /** New theme: a draft right away, opened in the wizard. It stays a draft until the wizard is finished or skipped. */
    public function newTheme(): void
    {
        if ($this->saveFirst()) {
            return;
        }
        $id = Store::save(null, __(self::T.'new_name'), Presets::simplify());
        Store::markDraft($id, true);
        $this->edit($id);
    }

    /** The wizard's first step: the draft takes the look of a template, or of Simplify's own look for a fresh start. */
    public function wizardFrom(int $id): void
    {
        $draft = Store::find($this->themeId);
        $source = $id > 0 ? Store::find($id) : null;
        if (! $this->wizard || $draft === null || ! $draft['draft'] || ($id > 0 && ($source === null || $source['draft']))) {
            return;
        }
        Store::save($draft['id'], $draft['name'], $source['data'] ?? Presets::simplify());
        $this->from = $id > 0 ? $id : ($id === 0 ? 0 : -1);
        $this->load($draft['id']);
        $this->dispatch('simplify-themes-wizard', keep: true);
    }

    /** The wizard's last step: the basics and the name go into the draft, which is a theme from here on, opened in the editor. */
    public function finishWizard(string $name, string $accent, string $accentDark, string $font, int $radius): void
    {
        $draft = Store::find($this->themeId);
        if (! $this->wizard || $draft === null || ! $draft['draft']) {
            return;
        }
        $clean = Theme::name($name);
        if ($clean === null) {
            $this->addError('data.name', __(self::T.'name_invalid', ['max' => Theme::NAME_MAX]));

            return;
        }
        $data = $draft['data'];
        // Only what is a real colour or a font of this panel replaces what the draft has; Theme::clean (in Store::save)
        // keeps the radius in range.
        foreach (['light' => $accent, 'dark' => $accentDark] as $mode => $colour) {
            if (Colour::valid(strtolower($colour))) {
                $data[$mode]['accent'] = strtolower($colour);
            }
        }
        if (in_array($font, Theme::fontKeys(Store::uploadedFonts()), true)) {
            $data['font'] = $font;
        }
        $data['radius'] = $radius;
        Store::save($draft['id'], $clean, $data);
        $this->leaveWizard($draft['id']);
    }

    /** Skip wizard: the draft is a theme as it is, opened in the editor. */
    public function skipWizard(): void
    {
        if ($this->wizard && $this->isDraft()) {
            $this->leaveWizard((int) $this->themeId);
        }
    }

    private function leaveWizard(int $id): void
    {
        Store::markDraft($id, false);
        $this->wizard = false;
        $this->load($id);
        $this->editing = true;
    }

    /**
     * Easy › Pick a look: the look of another theme, for the editor to put in the open theme. The browser does that
     * itself: Simplify takes what the server changes as the new starting point, so "Changes made" never came (TH-B31).
     *
     * @return array<string, mixed>|null null when this theme cannot take that look
     */
    public function look(int $id): ?array
    {
        $source = $id > 0 ? Store::find($id) : null;
        if (! $this->editing || ! $this->editable() || ($id > 0 && ($source === null || $source['draft']))) {
            return null;
        }

        return $source['data'] ?? Presets::simplify();
    }

    /**
     * Developer › The CSS your options make: the style block of the theme as it stands in the editor, own CSS left out.
     *
     * @param  array<string, mixed>  $theme
     */
    public function optionCss(array $theme): string
    {
        $clean = Theme::clean($theme, Theme::fontKeys(Store::uploadedFonts()), array_column(Files::all('image'), 'id'));

        return Head::css(['css' => null] + $clean);
    }

    /** Whether the theme in the editor can be changed: not Simplify's own look, not a built-in theme. */
    public function editable(?int $id = null): bool
    {
        $theme = Store::find($id ?? $this->themeId);

        return $theme !== null && $theme['builtin'] === null;
    }

    public function save(): void
    {
        $before = Store::active(user())['data'] ?? null;
        if ($this->editing && $this->editable()) {
            $name = Theme::name($this->data['name'] ?? null);
            if ($name === null) {
                $this->addError('data.name', __(self::T.'name_invalid', ['max' => Theme::NAME_MAX]));

                return;
            }
            Store::save($this->themeId, $name, (array) ($this->data['theme'] ?? []));
        }
        Store::saveSettings($this->saveUse((int) $this->themeId), (bool) ($this->data['pick'] ?? false), StatusPage::supported() ? (bool) ($this->data['status'] ?? false) : null);
        $this->editing ? $this->load((int) $this->themeId) : $this->overview();
        Notification::make()->title(__(self::T.'saved'))->success()->send();
        // The panel wears another look from here on. Without a fresh page this one kept the old look, and the next menu
        // click put the new one on top of it (TH-B34).
        if ((Store::active(user())['data'] ?? null) !== $before) {
            if ($this->editing) {
                session()->flash(self::AGAIN, (int) $this->themeId);
            }
            $this->redirect(self::getUrl(panel: 'admin'), navigate: false);
        }
    }

    /** Whether the page holds something Save has not stored yet. */
    private function changed(): bool
    {
        $settings = Store::settings()['pick'] !== (bool) ($this->data['pick'] ?? false)
            || (StatusPage::supported() && Store::settings()['status'] !== (bool) ($this->data['status'] ?? false))
            || $this->pendingUse() !== $this->storedUse((int) $this->themeId);
        if (! $this->editing || ! $this->editable()) {
            return $settings;
        }
        $stored = Store::find($this->themeId);
        $theme = Theme::clean((array) ($this->data['theme'] ?? []), Theme::fontKeys(Store::uploadedFonts()), array_column(Files::all('image'), 'id'));

        return $settings || $stored === null || $stored['name'] !== trim((string) ($this->data['name'] ?? '')) || $stored['data'] !== $theme;
    }

    /** Actions that leave this theme run only without unsaved changes: nothing is lost without asking (P-38). */
    private function saveFirst(): bool
    {
        if (! $this->changed()) {
            return false;
        }
        Notification::make()->title(__(self::T.'save_first'))->warning()->send();

        return true;
    }

    /**
     * The cards of the overview: Simplify's own look first (the standard), then the panel's own themes, then the other
     * built-in ones. `used` lists who uses a theme (everyone, admins, you, status), `mine` marks the one this admin sees.
     *
     * @return list<array{id: int, name: string, data: array<string, mixed>, builtin: bool, draft: bool, used: list<string>, mine: bool}>
     */
    public function cards(): array
    {
        $own = $builtIn = [];
        $mine = Store::activeId(user());
        foreach (Store::themes() as $theme) {
            $card = ['id' => $theme['id'], 'name' => $theme['name'], 'data' => $theme['data'], 'builtin' => $theme['builtin'] !== null, 'draft' => $theme['draft']];
            $card['builtin'] ? $builtIn[] = $card : $own[] = $card;
        }
        $all = [['id' => 0, 'name' => 'Simplify', 'data' => Presets::simplify(), 'builtin' => true, 'draft' => false], ...$own, ...$builtIn];

        return array_map(fn (array $card) => $card + ['used' => $this->usedBy($card['id']), 'mine' => $card['id'] === $mine], $all);
    }

    /**
     * "In use now": the theme for everyone, the one for admins and the one this admin sees, each with why (`note`:
     * null for a choice of its own, or the words for following another).
     *
     * @return list<array{who: string, id: int, name: string, data: array<string, mixed>, note: ?string}>
     */
    public function inUseNow(): array
    {
        $settings = Store::settings();
        $everyone = $settings['default'] !== null && Store::usable($settings['default']) ? $settings['default'] : 0;
        $valid = fn (?int $id) => $id !== null && ($id === 0 || Store::usable($id));
        $admins = $valid($settings['admins']) ? $settings['admins'] : null;
        $you = Store::choice((int) user()?->id);
        $slot = function (string $who, int $id, ?string $note) {
            $theme = Store::find($id);

            return ['who' => $who, 'id' => $theme['id'] ?? 0, 'name' => $theme['name'] ?? 'Simplify', 'data' => $theme['data'] ?? Presets::simplify(), 'note' => $note];
        };

        return [
            $slot('everyone', $everyone, null),
            $slot('admins', $admins ?? $everyone, $admins === null ? 'same_as_everyone' : null),
            $slot('you', Store::activeId(user()), $valid($you) ? null : 'no_own_pick'),
        ];
    }

    /** @return list<string> who uses this theme: everyone, admins, you, status */
    private function usedBy(int $id): array
    {
        $settings = Store::settings();
        $everyone = ($settings['default'] ?? 0) === $id;

        return array_keys(array_filter([
            'everyone' => $everyone,
            'admins' => $settings['admins'] === $id,
            'you' => Store::choice((int) user()?->id) === $id,
            'status' => $everyone && $settings['status'] && StatusPage::supported(),
        ]));
    }

    /** Font, background and effect of a card, in a few words. @param array<string, mixed> $theme */
    public function meta(array $theme): string
    {
        $font = Fonts::BUNDLED[$theme['font']][0] ?? (Store::uploadedFonts()[Fonts::uploadedId((string) $theme['font']) ?? 0] ?? 'Inter');
        $look = $theme['effect'] !== 'none' ? __(self::T.'fx_'.$theme['effect']) : ($theme['cards'] === 'picture' ? __(self::T.'picture_cards') : __(self::T.'no_effect'));

        return $font.' · '.__(self::T.'bg_'.$theme['bg']).' · '.$look;
    }

    /** Why a theme cannot be deleted now (who still uses it), or null. */
    public function inUse(int $id): ?string
    {
        $who = array_values(array_intersect(['everyone', 'admins', 'you'], $this->usedBy($id)));

        return $who === [] ? null : __(self::T.'delete_in_use', ['who' => __(self::T.'tag_'.$who[0])]);
    }

    /** A copy of any theme (built in or not), opened in the editor. */
    public function duplicate(int $id): void
    {
        if ($this->isDraft($id) || $this->saveFirst()) {
            return;
        }
        $theme = $id === 0 ? ['name' => 'Simplify', 'data' => Presets::simplify()] : Store::find($id);
        if ($theme !== null) {
            $this->edit(Store::save(null, Str::limit(__(self::T.'copy_of', ['name' => $theme['name']]), Theme::NAME_MAX, ''), $theme['data']));
        }
    }

    /** @return array{me: bool, admins: bool, everyone: bool} who this theme is for as stored */
    private function storedUse(int $id): array
    {
        $used = $this->usedBy($id);

        return ['me' => in_array('you', $used, true), 'admins' => in_array('admins', $used, true), 'everyone' => in_array('everyone', $used, true)];
    }

    /**
     * Who this theme is for on the page. Use for… changes it in the browser and it waits for Save ("Changes made";
     * P-38, TH-B26, TH-B31).
     *
     * @return array{me: bool, admins: bool, everyone: bool}
     */
    public function pendingUse(): array
    {
        $use = (array) ($this->data['use'] ?? []);

        return ['me' => (bool) ($use['me'] ?? false), 'admins' => (bool) ($use['admins'] ?? false), 'everyone' => (bool) ($use['everyone'] ?? false)];
    }

    /** Stores Use for… of this theme on Save; returns the theme for everyone (null: Simplify's own look). */
    private function saveUse(int $id): ?int
    {
        $default = Store::settings()['default'];
        if ($this->isDraft($id)) {
            return $default;
        }
        [$want, $now] = [$this->pendingUse(), $this->storedUse($id)];
        if ($want['me'] !== $now['me']) {
            Store::saveChoice((int) user()->id, $want['me'] ? $id : null);
        }
        if ($want['admins'] !== $now['admins']) {
            Store::saveAdmins($want['admins'] ? $id : null);
        }

        // Off for everyone is Simplify's own look again.
        return $want['everyone'] === $now['everyone'] ? $default : ($want['everyone'] && $id !== 0 ? $id : null);
    }

    /** What the editor needs to draw fonts and pictures. @return array<string, mixed> */
    public function library(): array
    {
        $fonts = [];
        foreach (Fonts::BUNDLED as $key => [$label, $family, $generic, $files]) {
            $fonts[] = ['key' => $key, 'label' => $label, 'stack' => Fonts::stack($key, []), 'note' => __(self::T.'font_'.$key), 'mono' => $generic === 'mono',
                'faces' => array_map(fn (array $f) => ['family' => $family, 'url' => url('/simplify-themes/font/'.$f[0]), 'weight' => $f[1], 'format' => 'woff2'], $files)];
        }
        $uploadedFonts = [];
        $images = [];
        foreach (Files::all() as $file) {
            if ($file['kind'] === 'font') {
                $uploadedFonts[] = ['id' => $file['id'], 'key' => Fonts::uploadedKey($file['id']), 'label' => $file['name'], 'stack' => Fonts::stack(Fonts::uploadedKey($file['id']), [$file['id'] => $file['name']]),
                    'size' => $file['size'], 'used' => Files::inUse($file['id'], 'font'), 'faces' => [['family' => Fonts::uploadedFamily($file['name']), 'url' => Files::url($file['file']), 'weight' => '100 900', 'format' => str_ends_with($file['file'], '.ttf') ? 'truetype' : 'woff2']]];
            } else {
                $images[] = ['id' => $file['id'], 'name' => $file['name'], 'url' => Files::url($file['file']), 'size' => $file['size'], 'used' => Files::inUse($file['id'], 'image')];
            }
        }

        return ['fonts' => $fonts, 'uploaded' => $uploadedFonts, 'images' => $images, 'simplify' => Presets::simplify()];
    }

    protected function getHeaderActions(): array
    {
        // Pelican makes every action an icon button when people keep its default button style; in a menu each item keeps
        // its words (TH-B8).
        $menu = fn (array $actions, string $label, string $icon) => ActionGroup::make(array_map(fn (Action $action) => $action->grouped(), $actions))
            ->label($label)->icon($icon)->color('gray');
        $use = fn (string $who) => Action::make('use_'.$who)->label(__(self::T.'use_'.$who))
            ->icon(fn () => $this->pendingUse()[$who] ? 'tabler-circle-check' : 'tabler-circle')
            ->alpineClickHandler("\$dispatch('simplify-themes-use', { who: '{$who}' })");
        // Save last, as on every Simplify page (ADDONS.md, "Page head").
        $save = Action::make('save')->label(__(self::T.'save'))->icon('tabler-device-floppy')->action('save')->keyBindings(['mod+s'])->visible(fn () => ! $this->wizard);

        // Every action is always there; which show depends on the overview or the editor, checked when drawn.
        $overview = fn () => ! $this->editing && ! $this->wizard;
        $editor = fn () => $this->editing;

        return [
            Action::make('newTheme')->label(__(self::T.'new'))->icon('tabler-plus')->color('gray')->visible($overview)
                ->action(fn () => $this->newTheme()),
            $menu([
                Action::make('import')->label(__(self::T.'import'))->icon('tabler-upload')
                    ->schema([FileUpload::make('file')->label(__(self::T.'import_file'))->acceptedFileTypes(['application/json', 'text/plain'])->maxSize(64)->storeFiles(false)->required()])
                    ->action(fn (array $data) => $this->saveFirst() || $this->import($data['file'] ?? null)),
            ], __(self::T.'more'), 'tabler-dots')->iconButton()->visible($overview),
            Action::make('back')->label(__(self::T.'all_themes'))->icon('tabler-arrow-left')->color('gray')->visible(fn () => $this->editing || $this->wizard)->action(fn () => $this->back()),
            $menu([$use('me'), $use('admins'), $use('everyone')], __(self::T.'use_for'), 'tabler-users')->button()->visible($editor),
            $menu([
                Action::make('duplicate')->label(__(self::T.'duplicate'))->icon('tabler-copy')->action(fn () => $this->duplicate((int) $this->themeId)),
                Action::make('renameThis')->label(__(self::T.'rename'))->icon('tabler-pencil')->visible(fn () => $this->editable())
                    ->action(fn () => $this->replaceMountedAction('rename', ['id' => $this->themeId])),
                Action::make('export')->label(__(self::T.'export'))->icon('tabler-download')->action(fn () => $this->exportTheme((int) $this->themeId)),
                Action::make('reset')->label(__(self::T.'reset'))->icon('tabler-restore')->visible(fn () => $this->editable())
                    ->alpineClickHandler("\$dispatch('simplify-themes-reset')"),
                Action::make('deleteThis')->label(__(self::T.'delete'))->icon('tabler-trash')->color('danger')->visible(fn () => $this->editable())
                    ->action(fn () => $this->replaceMountedAction('deleteTheme', ['id' => $this->themeId])),
            ], __(self::T.'more'), 'tabler-dots')->iconButton()->visible($editor),
            $save,
        ];
    }

    /** Rename, from a card's ⋯ or the editor's: the name only, saved at once. */
    public function renameAction(): Action
    {
        return Action::make('rename')->label(__(self::T.'rename'))->modalHeading(__(self::T.'rename'))
            ->fillForm(fn (array $arguments) => ['name' => Store::find((int) ($arguments['id'] ?? 0))['name'] ?? ''])
            ->schema([TextInput::make('name')->label(__(self::T.'name'))->required()->maxLength(Theme::NAME_MAX)])
            ->action(function (array $data, array $arguments) {
                $id = (int) ($arguments['id'] ?? 0);
                $name = Theme::name($data['name'] ?? null);
                if (! $this->editable($id) || $this->isDraft($id) || $name === null || ($this->editing && $this->saveFirst())) {
                    return;
                }
                Store::save($id, $name, Store::find($id)['data'] ?? []);
                if ($this->editing) {
                    $this->load($id);
                }
                Notification::make()->title(__(self::T.'saved'))->success()->send();
            });
    }

    /** Delete, from a card's ⋯ or the editor's: never a built-in theme, and not while someone uses it. */
    public function deleteThemeAction(): Action
    {
        return Action::make('deleteTheme')->label(__(self::T.'delete'))->color('danger')->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => __(self::T.'delete_heading', ['name' => Store::find((int) ($arguments['id'] ?? 0))['name'] ?? '']))
            ->modalDescription(__(self::T.'delete_help'))
            ->action(function (array $arguments) {
                $id = (int) ($arguments['id'] ?? 0);
                if (! $this->editable($id) || ($why = $this->inUse($id)) !== null) {
                    Notification::make()->title($why ?? __(self::T.'builtin_help'))->warning()->send();

                    return;
                }
                Store::delete($id);
                if ($this->themeId === $id) {
                    $this->themeId = null;
                }
                if ($this->themeId === null || ! $this->editing) {
                    $this->overview();
                }
            });
    }

    public function uploadFontAction(): Action
    {
        return Action::make('uploadFont')->label(__(self::T.'font_upload'))->icon('tabler-upload')->color('gray')
            ->modalHeading(__(self::T.'font_upload'))->modalDescription(__(self::T.'font_upload_help'))
            ->schema([
                TextInput::make('name')->label(__(self::T.'font_name'))->required()->maxLength(40)->regex(Fonts::NAME_PATTERN),
                FileUpload::make('file')->label(__(self::T.'font_file'))->maxSize(intdiv(Files::FONT_MAX, 1024))->storeFiles(false)->required(),
            ])
            ->action(function (array $data) {
                $file = $data['file'] ?? null;
                if (! $file instanceof TemporaryUploadedFile) {
                    return;
                }
                try {
                    $id = Files::storeFont($file, trim((string) $data['name']));
                    $this->dispatch('simplify-themes-uploaded', font: Fonts::uploadedKey($id));
                } catch (RuntimeException $e) {
                    Notification::make()->title(__(self::T.$e->getMessage(), ['size' => Files::imageMegabytes()]))->danger()->send();
                }
            });
    }

    public function uploadImageAction(): Action
    {
        return Action::make('uploadImage')->label(__(self::T.'image_upload'))->icon('tabler-upload')->color('gray')
            ->modalHeading(__(self::T.'image_upload'))->modalDescription(__(self::T.'image_upload_help', ['size' => Files::imageMegabytes()]))
            ->schema([FileUpload::make('file')->hiddenLabel()->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                ->maxSize(intdiv(Files::IMAGE_MAX, 1024))->storeFiles(false)->required()])
            ->action(function (array $data, array $arguments) {
                $file = $data['file'] ?? null;
                if (! $file instanceof TemporaryUploadedFile) {
                    return;
                }
                try {
                    $this->dispatch('simplify-themes-uploaded', image: Files::storeImage($file), dark: (bool) ($arguments['dark'] ?? false), offline: (bool) ($arguments['offline'] ?? false));
                } catch (RuntimeException $e) {
                    Notification::make()->title(__(self::T.$e->getMessage(), ['size' => Files::imageMegabytes()]))->danger()->send();
                }
            });
    }

    public function removeFileAction(): Action
    {
        return Action::make('removeFile')->label(__(self::T.'remove'))->icon('tabler-trash')->color('danger')->iconButton()
            ->requiresConfirmation()->modalHeading(__(self::T.'remove_heading'))
            ->action(function (array $arguments) {
                if (! Files::remove((int) ($arguments['id'] ?? 0))) {
                    Notification::make()->title(__(self::T.'remove_in_use'))->warning()->send();
                }
            });
    }

    /** A theme as it is stored (Simplify's own look as it ships), as a file to import on another panel. */
    public function exportTheme(int $id): ?StreamedResponse
    {
        $theme = $id === 0 ? ['name' => 'Simplify', 'data' => Presets::simplify()] : Store::find($id);
        if ($theme === null) {
            return null;
        }
        $json = json_encode(['simplify-theme' => 1, 'name' => $theme['name'], 'theme' => $theme['data']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, (Str::slug($theme['name']) ?: 'theme').'.json', ['Content-Type' => 'application/json']);
    }

    /** A theme from an exported file: checked like any other (Theme::clean), uploads it points at are dropped. */
    private function import(mixed $file): bool
    {
        $json = $file instanceof TemporaryUploadedFile ? json_decode((string) $file->get(), true) : null;
        $name = is_array($json) ? Theme::name($json['name'] ?? null) : null;
        if (! is_array($json) || ($json['simplify-theme'] ?? null) !== 1 || $name === null || ! is_array($json['theme'] ?? null)) {
            Notification::make()->title(__(self::T.'import_invalid'))->danger()->send();

            return false;
        }
        // The file names uploads by their number on the panel it came from: none of them comes along.
        $theme = array_diff_key($json['theme'], array_flip(Theme::UPLOADS));
        foreach (Theme::FONT_SLOTS as $slot) {
            if (is_string($theme[$slot] ?? null) && Fonts::uploadedId($theme[$slot]) !== null) {
                unset($theme[$slot]);
            }
        }
        $this->edit(Store::save(null, $name, $theme));
        Notification::make()->title(__(self::T.'imported', ['name' => $name]))->success()->send();

        return true;
    }
}
