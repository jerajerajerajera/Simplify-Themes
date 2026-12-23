<?php

declare(strict_types=1);

namespace Simplify\Themes\Filament\Admin\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Simplify\Themes\Support\Effects;
use Simplify\Themes\Support\Files;
use Simplify\Themes\Support\Fonts;
use Simplify\Themes\Support\Head;
use Simplify\Themes\Support\Presets;
use Simplify\Themes\Support\StatusPage;
use Simplify\Themes\Support\Store;
use Simplify\Themes\Support\Theme;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin › Simplify › Themes. The home screen says who sees which theme now and lists the panel's own themes and the
 * ready-made ones as cards, each with Use… (who should see it; applies at once, after its own dialog) and Edit. The editor
 * shows one theme at three levels (Easy, Advanced, Developer) beside the panel itself wearing it; the page switch above
 * that example says which page is shown and which parts Advanced lists. Nothing in a theme saves by itself (P-38): the
 * page carries data-simplify-unsaved on `data`. Simplify's own look (id 0) and the themes in Presets::BUILT_IN are ready
 * made: used and copied, never changed. Root admins only. With Simplify it opens inside Simplify's Admin page.
 */
final class Themes extends Page
{
    private const T = 'simplify-themes::themes.';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-palette';

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'simplify-themes';

    protected string $view = 'simplify-themes::themes';

    /** The theme that is open in the editor, or on the home screen the one this admin sees: 0 is Simplify's own look. */
    public ?int $themeId = null;

    public bool $editing = false;

    /**
     * What the page holds: name, theme, pick and status. The browser can send anything here; it is compared for "Changes made" and only Save stores it.
     *
     * @var array<string, mixed>
     */
    public array $data = ['name' => '', 'theme' => [], 'pick' => false, 'status' => false];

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
        return $this->editing ? (string) $this->data['name'] : __(self::T.'title');
    }

    public function getSubheading(): ?string
    {
        return $this->editing ? __(self::T.'subtitle') : null;
    }

    public function mount(): void
    {
        Store::addReadyMade();
        Store::addBuiltIn();
        $this->overview();
        // The address names the open theme, so a fresh page (a Save that changed what this admin sees, TH-B34, Discard, or
        // the browser's own reload) comes back to it.
        $open = (int) request()->query('theme');
        if ($this->editable($open)) {
            $this->edit($open);
        }
    }

    /** The home screen. The page holds the look this admin sees until a theme is opened. */
    private function overview(): void
    {
        $this->editing = false;
        $this->load(Store::activeId(user()));
    }

    private function load(int $id): void
    {
        $theme = $id === 0 ? null : Store::find($id);
        $this->themeId = $theme['id'] ?? 0;
        $this->data = ['name' => $theme['name'] ?? 'Simplify', 'theme' => $theme['data'] ?? Presets::simplify(), 'pick' => Store::settings()['pick'], 'status' => Store::settings()['status']];
        $this->resetErrorBag();
        // The editor compares against what was opened, for its own "Changes made" bar without Simplify.
        $this->dispatch('simplify-themes-opened');
    }

    /** Edit: the theme in the editor, unless there are changes to save or discard first. A ready-made theme opens as a copy. */
    public function edit(int $id): void
    {
        if (! $this->editable($id)) {
            $this->duplicate($id);

            return;
        }
        if (! $this->saveFirst()) {
            $this->load($id);
            $this->editing = true;
        }
    }

    /** "All themes": back to the home screen, unless there are changes to save or discard first. */
    public function back(): void
    {
        if (! $this->saveFirst()) {
            $this->overview();
        }
    }

    /**
     * The theme as it stands in the editor, for the example beside it: the style block its options make (own CSS left
     * out) and the settings of its moving background, null without one. Changes nothing and draws nothing again.
     *
     * @param  array<string, mixed>  $theme
     * @return array{css: string, fx: ?string}
     */
    #[Renderless]
    public function look(array $theme): array
    {
        $clean = Theme::clean($theme, Theme::fontKeys(Store::uploadedFonts()), array_column(Files::all('image'), 'id'));

        return ['css' => Head::css(['css' => null] + $clean), 'fx' => $clean['effect'] === 'none' ? null : json_encode(Effects::settings($clean), JSON_THROW_ON_ERROR)];
    }

    /** Whether a theme can be changed: not Simplify's own look, not a built-in theme. */
    public function editable(?int $id = null): bool
    {
        $theme = Store::find($id ?? $this->themeId);

        return $theme !== null && $theme['builtin'] === null;
    }

    public function save(): void
    {
        $before = Store::active(user())['data'] ?? null;
        if (! $this->store()) {
            return;
        }
        $this->editing ? $this->load((int) $this->themeId) : $this->overview();
        $said = Notification::make()->title(__(self::T.'saved'))->success();
        // A theme of nobody: Save alone changes nothing anyone sees, so it says so, with the way on.
        if ($this->editing && $this->usedBy((int) $this->themeId) === []) {
            $said->body(__(self::T.'saved_unused'))->actions([Action::make('use')->label(__(self::T.'use_light').'…')->button()->close()->dispatch('simplify-themes-use', ['id' => (int) $this->themeId])]);
        }
        $said->send();
        // The panel wears another look from here on. Without a fresh page this one kept the old look, and the next menu
        // click put the new one on top of it (TH-B34).
        if ((Store::active(user())['data'] ?? null) !== $before) {
            $this->fresh();
        }
    }

    /** Puts what the page holds in the database; false when the name is not one. */
    private function store(): bool
    {
        if ($this->editing && $this->editable()) {
            $name = Theme::name($this->data['name'] ?? null);
            if ($name === null) {
                $this->addError('data.name', __(self::T.'name_invalid', ['max' => Theme::NAME_MAX]));

                return false;
            }
            Store::save($this->themeId, $name, (array) ($this->data['theme'] ?? []));
        }
        Store::saveSettings(Store::settings()['default'], (bool) ($this->data['pick'] ?? false), StatusPage::supported() ? (bool) ($this->data['status'] ?? false) : null);

        return true;
    }

    /** The page again as a whole, with the open theme still open. */
    private function fresh(): void
    {
        $this->redirect(self::getUrl($this->editing ? ['theme' => (int) $this->themeId] : [], panel: 'admin'), navigate: false);
    }

    /** The second half of Use… with changes in the editor (useFor): the page comes back with everything saved. */
    public function reopen(): void
    {
        Notification::make()->title(__(self::T.'saved'))->success()->send();
        $this->fresh();
    }

    /** Whether the page holds something Save has not stored yet. */
    private function changed(): bool
    {
        $settings = Store::settings()['pick'] !== (bool) ($this->data['pick'] ?? false)
            || (StatusPage::supported() && Store::settings()['status'] !== (bool) ($this->data['status'] ?? false));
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
     * built-in ones. `used` lists who uses a theme (see usedBy), `mine` marks the one this admin sees.
     *
     * @return list<array{id: int, name: string, data: array<string, mixed>, builtin: bool, used: list<string>, mine: bool}>
     */
    public function cards(): array
    {
        $own = $builtIn = [];
        $mine = Store::activeId(user());
        foreach (Store::themes() as $theme) {
            $card = ['id' => $theme['id'], 'name' => $theme['name'], 'data' => $theme['data'], 'builtin' => $theme['builtin'] !== null];
            $card['builtin'] ? $builtIn[] = $card : $own[] = $card;
        }
        $all = [['id' => 0, 'name' => 'Simplify', 'data' => Presets::simplify(), 'builtin' => true], ...$own, ...$builtIn];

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
        $everyone = $settings['default'] !== null && Store::find($settings['default']) !== null ? $settings['default'] : 0;
        $valid = fn (?int $id) => $id !== null && ($id === 0 || Store::find($id) !== null);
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

    /** @return list<string> who uses this theme: everyone, admins, you, picked (other people chose it themselves), status */
    private function usedBy(int $id): array
    {
        $settings = Store::settings();
        $everyone = ($settings['default'] ?? 0) === $id;

        return array_keys(array_filter([
            'everyone' => $everyone,
            'admins' => $settings['admins'] === $id,
            'you' => Store::choice((int) user()?->id) === $id,
            'picked' => $settings['pick'] && Store::pickedByOthers($id, (int) user()?->id),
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
        if ($this->saveFirst()) {
            return;
        }
        $theme = $id === 0 ? ['name' => 'Simplify', 'data' => Presets::simplify()] : Store::find($id);
        if ($theme !== null) {
            $this->edit(Store::save(null, Str::limit(__(self::T.'copy_of', ['name' => $theme['name']]), Theme::NAME_MAX, ''), $theme['data']));
        }
    }

    /** Use…: who should see a theme. Applies at once, with whatever the page still holds unsaved: they see what you see. */
    public function useThemeAction(): Action
    {
        $id = fn (array $arguments): int => (int) ($arguments['id'] ?? 0);
        $name = fn (int $theme): string => $this->editing && $theme === $this->themeId ? (string) ($this->data['name'] ?? '') : (Store::find($theme)['name'] ?? 'Simplify');
        $who = fn (string $key) => Checkbox::make($key)->label(__(self::T.'use_'.$key))->helperText(__(self::T.'use_'.$key.'_help'));

        return Action::make('useTheme')->label(__(self::T.'use_light').'…')->icon('tabler-users')->color('gray')->modalWidth('lg')
            ->modalHeading(fn (array $arguments) => __(self::T.'use_who', ['name' => $name($id($arguments))]))->modalSubmitActionLabel(__(self::T.'use_now'))
            ->fillForm(function (array $arguments) use ($id) {
                $used = $this->usedBy($id($arguments));

                return ['everyone' => in_array('everyone', $used, true), 'admins' => in_array('admins', $used, true), 'me' => in_array('you', $used, true)];
            })
            ->schema([$who('everyone'), $who('admins'), $who('me')])
            ->action(fn (array $data, array $arguments) => $this->useFor($id($arguments), $data));
    }

    /** @param array<string, mixed> $want everyone, admins and me, each on or off */
    private function useFor(int $id, array $want): void
    {
        if ($id !== 0 && Store::find($id) === null) {
            return;
        }
        $before = Store::active(user())['data'] ?? null;
        $changed = $this->changed();
        if ($changed && ! $this->store()) {
            return;
        }
        $used = $this->usedBy($id);
        $turned = fn (string $key, string $tag) => (bool) ($want[$key] ?? false) !== in_array($tag, $used, true);
        if ($turned('me', 'you')) {
            Store::saveChoice((int) user()->id, ($want['me'] ?? false) ? $id : null);
        }
        if ($turned('admins', 'admins')) {
            Store::saveAdmins(($want['admins'] ?? false) ? $id : null);
        }
        if ($turned('everyone', 'everyone')) {
            // Off for everyone is Simplify's own look again.
            Store::saveSettings(($want['everyone'] ?? false) && $id !== 0 ? $id : null, Store::settings()['pick']);
        }
        if ($changed) {
            // Saved here and not by Simplify's own Save: it has nothing left to ask about, and has to know before the page goes.
            $this->js('window.SimplifyUnsaved?.done(); $wire.reopen()');

            return;
        }
        Notification::make()->title(__(self::T.'saved'))->success()->send();
        if ((Store::active(user())['data'] ?? null) !== $before) {
            $this->fresh();
        }
    }

    /** Leaving the editor with changes, without Simplify (which asks this itself). */
    public function leaveAction(): Action
    {
        return Action::make('leave')->requiresConfirmation()->modalHeading(__(self::T.'changes_made'))->modalDescription(null)->color('primary')
            ->modalSubmitActionLabel(__(self::T.'save'))
            ->extraModalFooterActions(fn (Action $action) => [$action->makeModalSubmitAction('discard', ['discard' => true])->label(__(self::T.'discard'))->color('gray')])
            ->action(function (array $arguments) {
                if (! ($arguments['discard'] ?? false)) {
                    $this->save();
                    if ($this->changed()) {
                        return;
                    }
                }
                $this->overview();
            });
    }

    /** New theme: a name and what it starts from, then straight into the editor. */
    private function newThemeAction(): Action
    {
        return Action::make('newTheme')->label(__(self::T.'new'))->icon('tabler-plus')->color('gray')->modalSubmitActionLabel(__(self::T.'start_editing'))
            ->fillForm(['name' => __(self::T.'new_name'), 'from' => 0])
            ->schema([
                TextInput::make('name')->label(__(self::T.'name'))->required()->maxLength(Theme::NAME_MAX),
                ViewField::make('from')->label(__(self::T.'cl_start'))->view('simplify-themes::partials.start-from')->viewData(['themes' => $this->cards()]),
            ])
            ->action(function (array $data) {
                $name = Theme::name($data['name'] ?? null);
                if ($name !== null && ! $this->saveFirst()) {
                    $this->edit(Store::save(null, $name, Store::find((int) ($data['from'] ?? 0))['data'] ?? Presets::simplify()));
                }
            });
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
        // Every action is always there; which show depends on the home screen or the editor, checked when drawn.
        $overview = fn () => ! $this->editing;
        $editor = fn () => $this->editing;

        return [
            $this->newThemeAction()->visible($overview),
            $menu([
                Action::make('import')->label(__(self::T.'import'))->icon('tabler-upload')
                    ->schema([FileUpload::make('file')->label(__(self::T.'import_file'))->acceptedFileTypes(['application/json', 'text/plain'])->maxSize(64)->storeFiles(false)->required()])
                    ->action(fn (array $data) => $this->saveFirst() || $this->import($data['file'] ?? null)),
            ], __(self::T.'more'), 'tabler-dots')->iconButton()->visible($overview),
            Action::make('back')->label(__(self::T.'all_themes'))->icon('tabler-arrow-left')->color('gray')->visible($editor)->alpineClickHandler("\$dispatch('simplify-themes-back')"),
            Action::make('use')->label(__(self::T.'use_light').'…')->icon('tabler-users')->color('gray')->visible($editor)
                ->alpineClickHandler(fn () => "\$dispatch('simplify-themes-use', { id: ".(int) $this->themeId.' })'),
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
            // Save last, as on every Simplify page (ADDONS.md, "Page head").
            Action::make('save')->label(__(self::T.'save'))->icon('tabler-device-floppy')->action('save')->keyBindings(['mod+s']),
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
                if (! $this->editable($id) || $name === null || ($this->editing && $this->saveFirst())) {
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
