# Simplify Themes

A plugin for the [Pelican panel](https://pelican.dev): make your own look for the panel, with clear editors and a live
preview. Pick colours for light and dark, a background (plain, gradient or your own picture), fonts (free fonts that
ship with the plugin, or your own) and, with Simplify, the shapes and the console colours.

It works on its own. **Works best with [Simplify](https://github.com/jerajerajerajera/simplify)**: with Simplify
installed it opens inside Simplify, it shows up in Simplify's add-on list and a theme also sets corners, spacing,
shadows, see-through cards and the console.

## Setup

1. Install the plugin from the Pelican Hub.
2. Open **Themes** in the admin menu, under **Plugins** (without Simplify under **Simplify**). The top says who sees which theme now. Below it are your
   themes (four ready-made ones to start with), then the ready-made themes that never change: Simplify's own look and
   Slate.
3. Press **Edit** on a theme, or **New theme** for one of your own. Change it beside the panel itself and press
   **Save**. Until you save, only the example changes.
4. Press **Use…** and tick who should see it: everyone, admins or only you.

## Highlights

- Your own themes with a live preview: colours for light and dark, a background, fonts and, with Simplify, shapes and
  the console.
- Ready-made themes to use as they are or to start from.
- Server cards that show each server's picture, with frosted glass.
- A theme for everyone, for admins or just for you, and optionally let everyone pick their own.

## All features

- **Home screen**: who sees which theme now (everyone, admins and you), your themes and the ready-made ones. Every theme
  has **Use…** and **Edit** on its card, with Rename, Duplicate, Export and Delete under ⋯.
- **Themes**: as many as you like. New, duplicate, rename, export as a file, import, reset to Simplify's look, delete. A
  theme someone uses cannot be deleted until another theme takes its place.
- **New theme**: a name and the theme to start from. It opens in the editor right away; nobody sees it until you say so.
- **Use…**: a theme for everyone, for admins or for yourself; one theme can serve several. It asks who should see the
  theme and holds as soon as you confirm. Who sees what: your own pick first, then the admins' theme (for admins), then the
  theme for everyone.
- **Ready-made themes**: Simplify's own look, and Slate (dark slate, each server's picture filling its card, frosted
  glass and a red accent, after a beta tester's own overview). Use them as they are, or **Edit a copy**.
- **Easy, Advanced, Developer**: one theme, three ways to change it; switching keeps everything you set. A theme opens in
  **Easy**: a colour, a font, a background and the sizes (text size with a Simplify that has `--ps-text-scale`, spacing,
  buttons, corners). **Advanced** has every part of the panel, page by page, each with what it is set to now.
  **Developer** has the theme's own CSS, the names Simplify keeps stable per page (with a Simplify that has that list;
  click a name to start a rule) and, read only, the CSS the options make. Each level says how much of it is set, and Easy
  lists what a theme has from the other two, with a way in.
- **The panel as the example** (with Simplify): beside the settings stands the panel itself in the theme as it is now, in
  light or dark. The switch above it (Overview, Server page, Admin pages) decides which page you see and which parts
  Advanced lists. Click a part of the panel to open its settings, or in Developer to start a rule for it; nothing else in
  the example does anything. On a phone the settings and the panel take turns. Without Simplify a drawn example takes its
  place.
- **Before you save** the page says who will see the change, and leaving with changes asks first.
- **Colours**: with Simplify ten roles (accent, background, cards, raised, text, muted text, lines, running, warning,
  danger), each with a light and a dark value, and a readability check against WCAG AA (4.5:1). Without Simplify five
  colours (accent, grey tint, running, warning, danger), from which Pelican makes its full palette. A warning never
  blocks Save.
- **Background**, for light and dark each: plain, your own gradient (2 to 6 colours with how softly they blend, linear, radial or conic, an angle
  dial, and a seamless repeat), or one of your pictures, with fade (a light veil in light mode, a dark one in dark mode), blur and fit.
- **Effect**: a moving background behind every page: shooting stars, snow, fireflies, rain, aurora or bubbles, with
  amount, speed, size, strength, glow, a direction dial and the theme's colours or your own. It pauses while the panel
  is not on screen, stays still for people who ask their device for less motion, and draws less on a phone.
- **Fonts**: a text font and a heading font from free fonts that ship with the plugin, or a font you upload; with
  Simplify also the console's font.
- **Corners, Buttons, Space and shadow** (with Simplify): corners, spacing, shadows and lines. Every part (cards, buttons, fields, badges and
  chips, pop-ups and menus) follows Corners until you open its chain and give it corners of its own. The main
  button is solid, soft or outlined, the size, and a colour of its own. The console has its own part under
  Server page.
- **Server cards** (with Simplify): Picture lets each server's background picture fill its card on the overview's grid,
  with status, players and CPU/RAM on frosted glass. A server's picture is set on its page (the pencil on its icon).
  The title on a card sits left, centred, as the server's logo or hidden (for banners that show the game's title).
  An offline server's picture is greyed, darkened, kept in full colour, replaced by one picture of your own, or drawn
  as Simplify draws it. The Offline label on every card is red, or a colour of the theme's own.
  **Card layout** (with a Simplify that gives every part of a card its own class): Own layout places every part of a
  card yourself: icon, software icon, title, MOTD, status label, status dot, game, add-on labels, players, CPU, RAM
  and the arrow. Drag a part on the sample card (guide lines show when it lines up; Alt places freely, the arrow keys
  take small steps), hide it with its eye, and pick its look, its size, its width and whether it shows always, only
  while running or only while offline. Start from a ready layout such as Neon offline. Places are kept in half
  percents from a corner, a side or the middle, so the layout fits every card size. Every part has a fixed class,
  `.ps-card-part-<name>` (shown with the part), for your own CSS. Picture cards also get sliders for the edge darkening
  and the glass behind text.
  **Overview layout** (with a Simplify that asks add-ons for it): full width, columns and card width as the starting
  point for everyone who sees the theme; each person can still change it under Customize on the overview.
- **CSS**: your own CSS on top of the theme, on every panel page that uses it (not on the login page). Only root
  administrators edit themes. Every `<` is removed, so it stays CSS; up to 50 KB. Add `?nocss` to the address to see a
  page without it.
- **Let people pick**, on the home screen: when you turn it on, everyone can choose one of the themes for themselves
  under **Customize › Theme** in their account menu (without Simplify: **My theme**). It is off by default.
- **Status page** (with a Simplify that offers add-on API 11): the public status page (/status and its own address) wears
  the default theme: colours, background, fonts and effect, light or dark as the visitor's device prefers. Title, logo,
  intro and your own CSS from Website › Status page stay as they are. It is off by default.

## Uploads

- **Fonts**: WOFF2 or TTF, up to 2 MB. The plugin checks the file itself, not its name. Only upload fonts you are
  allowed to use on your panel.
- **Pictures**: PNG, JPG or WebP, up to 5 MB. Every picture is drawn again and saved as WebP (at most 2560 pixels), so
  nothing else that was in the file is kept. This needs PHP's GD extension with WebP.
- Files are stored in the panel's private storage under a random name. Every value of a theme is checked against a fixed
  list; the only free text is the CSS in Developer, and that can never contain a `<`.

## What it sends where

Nothing leaves your panel. Every font ships with the plugin, nothing loads from another site.

The plugin adds three read-only routes; the two for files only answer a fixed file-name pattern:

- `/simplify-themes/font/{file}`: the fonts that ship with the plugin.
- `/simplify-themes/effects.js`: the script that draws a moving background, only on pages whose theme has one.
- `/simplify-themes/file/{file}`: the fonts and pictures you uploaded (a random name of 32 characters).

Both are open without signing in, because the login page uses the default theme too.

## If something goes wrong

To show Simplify's own look to everyone again, run on the panel:

```
sudo -u www-data php artisan simplify-themes:reset
```

Your themes and files stay.

## Fonts

The fonts in `resources/fonts` are free fonts under the SIL Open Font License; see
[`resources/fonts/LICENSES.txt`](resources/fonts/LICENSES.txt).

## License

[MIT](LICENSE.md)
