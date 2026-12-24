# Changelog

## Unreleased

## 2.0.0-rc.7

- Changed: with the newest Simplify, Themes is in the Admin menu under Plugins.
- Changed: with the newest Simplify, the Themes page follows its page style: as wide as every other page. The example beside the settings stays in sight when you scroll (TH-B40).
- Changed: with the newest Simplify, a theme with a gradient or picture shows account, admin and server pages on a phone as a card with room at its sides, so the text stays readable (TH-B41).
- Fixed: a theme with Inter for headings and another font for text showed its headings in the text's font. They are in Inter now; the title of the public status page still takes the text's font. Themes you already have keep the look they had: their headings are set to the text's font (TH-B39). Only if such a theme's own CSS changes the font of headings, check that they still look right.
- Fixed: the font samples in the editor showed Inter in your computer's own font (TH-B39).

## 2.0.0-rc.6

- Changed: with the newest Simplify, Themes is under Admin › Look, and My theme is under Customize › Theme, beside the other choices about how the panel looks, instead of a line of its own in the account menu.
- Fixed: on a panel with MariaDB or MySQL, saving a theme twice within a second could add a second copy of it (TH-B30).
- New: the editor is rebuilt around one question: what do you want to change? **Easy, Advanced and Developer** now say what is in them and how much of it is set. One switch (Overview, Server page, Admin pages) decides which page you see and which parts you change, and the parts are rows that say what they are set to. Every theme looks the same as before, and every option is still there.
- New: with Simplify the example is the panel itself at every level, in light or dark. Click a part of it to open the settings of that part (Developer: to start a rule for it).
- New: every theme has **Use…** and **Edit** on its own card. Use… asks who should see it (everyone, admins, only you) and holds as soon as you confirm. A ready-made theme is edited as a copy.
- New: before you save, the page says who will see the change. A theme nobody uses says so, with Use… beside it.
- Changed: **New theme** asks a name and the theme to start from, then opens the editor. The wizard and its drafts are gone; a draft you still had is now an ordinary theme.
- Changed: Easy no longer has Pick a look: New theme › Start from does that. Easy names the settings a theme has from the other levels, and a click opens them.
- Changed: a reload or Discard comes back to the theme that was open, instead of the home screen.
- Fixed: with a theme that hides the name on server cards (Slate), the overview could hang for seconds while Simplify kept making the hidden name smaller (TH-B38).
- Fixed: with Simplify, **Reset** showed no "Changes made" bar, and leaving the page dropped the change without asking (TH-B31).
- Fixed: a theme opened halfway down the page when you had scrolled in the list; it now opens at its top, and so does each level (TH-B33).
- Fixed: after a change of what you see, the panel kept the old look, and the next page could show parts of both. The page now comes back in the new look with the theme still open where you were (TH-B34).
- Fixed: a picture uploaded in Easy was set for light only, and Easy had no way to upload another one (TH-B35).
- Fixed: Developer's help said your CSS shows after Save and that class names can change; the example shows it at once and the listed names stay (TH-B36).
- Fixed: on a phone, tapping a theme seemed to do nothing, because its buttons were out of sight above the list (TH-B37).

## 2.0.0-rc.5

- Fixed: over a picture or gradient the Admin menu floated loose beside the page's card. On a computer it is now a card
  of the same kind, with the glass blur, and the breadcrumb sits inside the page's card instead of on its edge.
- Fixed: with a theme whose console follows the theme (Forest, Paper), the console's title **Live console** and the
  icons beside it were dark on a dark card in dark mode. They now take the dark colours.
- Fixed: the **Create server** button in Server Maker's popup looked switched off with a theme that has a light accent
  (Forest in dark mode): white text on light green. The popup now gets the theme's accent with text that reads on it.

## 2.0.0-rc.4

- New: Easy, Advanced and Developer. A theme opens in Easy: a look, a colour, a font, a background and the sizes on one page. Advanced has every tab as before. Developer has your own CSS (the CSS tab moved here), the names Simplify keeps stable on each page, the CSS your options make, and a live example: the panel itself beside your CSS, showing what you type at once (nothing is kept until you save). With Pick in the example you click a part of the panel to get its name. The level only decides what the editor shows; a theme stays one set of values and looks the same.
- New: Text size, one slider for every text in the panel (needs a Simplify with `--ps-text-scale`).
- New: Server cards › Card layout. With Own layout you place every part of a server card yourself: drag it on a sample card with guide lines, hide it with its eye, and pick its look, size, width and when it shows (always, running or offline). Start from Standard, Neon offline, Picture only or Players first. Every part has a fixed class, `.ps-card-part-<name>`, for the CSS tab. Needs a Simplify that has those classes; until then cards keep the standard layout. Thanks to Markus for the idea.
- New: Server cards › Edge darkening and Glass behind text, two sliders for Picture cards.
- New: a CSS tab. Your own CSS goes on top of the theme, on every panel page that uses the theme (not on the login page). Only root administrators edit themes; HTML is removed and it can be up to 50 KB. Add `?nocss` to the address to see a page without it. Thanks to Markus for the idea.
- New: Server cards › Offline servers › Coloured picture keeps an offline server's picture in full colour.
- New: Server cards › Offline label: Standard (as it was), Red or a colour of the theme's own. Red and an own colour fill the label on every server card, so an offline server stands out at a glance. Every theme, Slate included, stays on Standard until you choose otherwise.
- Changed: Use for… (Me, Admins, Everyone) now waits for Save, like every other change on the page: it shows "Changes made" first.
- Changed: the built-in theme Belzebub58 is now called Slate. Panels that use it keep it.

## 2.0.0-rc.3

- Changed: updates come from pelican.dev, the Pelican Hub's new address. Panels with the Hub key get beta updates again.
- Themes has a home screen. **In use now** says which theme everyone gets, which one admins get and which one you see.
  Below it are **Your themes** and the **Built in** ones. A click on a card selects it: the live preview beside the list
  shows it, with **Open**, **Use for…**, **Duplicate** and ⋯. Looking at a theme opens or changes nothing.
- **Open** opens that one theme. A strip above the tabs keeps saying which theme is open, whether it is yours or built
  in, and who uses it.
- **New theme** is a wizard in the whole content box: start from a template or start fresh, pick the basics (accent,
  font, corners) and name it. The new theme is there right away as a **Draft** that nobody can use yet; it becomes a
  theme when you finish the wizard or choose **Skip wizard**. Leave halfway and the draft waits on the home screen:
  continue it or delete it.
- Fixed: on a phone the snow (and the other moving backgrounds) jumped while scrolling: flakes vanished and showed up somewhere else each time the browser's bar slid away or came back. The pieces now go on where they were.
- Simplify's Settings › Emails can colour every email of the panel with the theme everyone sees ("Default theme"): its main button colour in light mode. Needs Simplify with add-on API 15.
- For developers: the list of connections between Simplify's plugins (`docs/koppelingen.md`) and its check are in this repository too. Nothing looks or works different.

- Server cards › Layout has a switch Game: a theme can hide the game or egg badge in the corner of each card for
  everyone (Simplify's Customize › Show on each card › Game, which each person can still change). Belzebub58 hides it.
- A background picture can now be up to 10 MB (was 5 MB), or less when PHP on the panel takes less. The upload says
  how big a picture may be here, and where to raise it for bigger files (NGINX and PHP).
- A built-in theme (Simplify, Belzebub58) cannot be changed, and its editor now says so: a notice above the editor with
  **Duplicate**, and controls that look locked. Before, the buttons simply did not respond.
- Cleaned up: Themes finds Simplify through its public add-on class, as Simplify's ADDONS.md describes, and a check guards that Themes names no internal class of Simplify. Nothing looks or works different.
- Thanks to VoiceCrack93 for the iPhone videos that showed these phone issues.
- Thanks to Markus for the suggestions on rc.1.

## 2.0.0-rc.1

- First release candidate of 2.0.0.
- Fixed: an imported theme with its own picture for offline server cards could show another picture, an upload of
  this panel that happened to have the same number. Import now leaves that picture out, like the backgrounds.
- Fixed: a long word in another language, such as "Sternschnuppen" under Background › Effect in German, no longer
  sticks out of its tile. Text in the whole add-on now breaks inside its box, with a hyphen where the browser knows the
  language. Found with every text set to its longest translation out of the 32 languages; that check now runs on every
  change.

## 2.0.0-beta.5

- **Snow**: the larger pieces are real snowflakes in three shapes that turn slowly; the small ones stay soft dots,
  like snow further away. Nothing to set: a theme with Snow simply shows it.
- **Themes overview**: Simplify, the standard look, is the first card; your own themes follow.
- **Editor**: the theme's name is a field above the tabs instead of a tab of its own.
- **Background**: a background and its own settings come first (gradient, or your pictures with Fade, Blur and Fit), then
  see-through cards, and the effect last.
- **Phone**: the theme cards and the editor's fields stand in the middle of the page, clear of the scroll bar.

## 2.0.0-beta.4

- **Phone**: Live preview opened with only its title on an iPhone; it shows the preview again. The Live preview button
  is an icon on a phone, so the tabs have more room.
- **Themes overview**: every theme is a card with its light and dark look, its font, background and effect, and who
  uses it (Everyone, Admins, You, Status page). The theme you see has an outline. A click opens it; ⋯ on a card opens,
  duplicates, renames, exports or deletes it. A theme in use cannot be deleted.
- **Use for…** on an opened theme: for you, for admins or for everyone, at once. Your own pick comes first, then the
  admins' theme, then the theme for everyone.
- Simplify's own look is a theme card, and **Belzebub58** is a new built-in theme: dark slate, picture server cards and
  a red accent, after belzebub58's own overview. Built-in themes can be used and duplicated, not changed.
- Let people pick and Status page are now on the overview, under **For everyone**.
- **Server cards: Picture** shows the player count at the top left of each card, where the icon was; the picture
  already shows which server it is.
- A new **Server cards** tab in the editor (with Simplify), with the card style moved there from Shapes:
  - **Title**: left, centred, the server's logo, or hidden for banners that already show the game's title (screen
    readers still read the name).
  - **Offline servers** on Picture cards: grey picture, dark picture, one picture of your own, or Simplify's offline
    drawing.
  - **Overview layout**: full width, columns and card width as the starting point for everyone who sees the theme.
    A choice of their own under Customize on the overview stays. Needs a Simplify that asks add-ons for it.
- Belzebub58 hides the card title and starts the overview full width, with 4 wide columns.
- **Corners per part** on Shapes (with Simplify): cards, buttons, fields, badges and chips, and pop-ups and menus
  each have their own corners. A closed chain keeps a part following Corners, as before; open the chain to set that
  part by itself, up to fully round for buttons, fields and badges. Existing themes keep every part linked and look
  the same.
- **Buttons** on Shapes: the main button solid, soft or outlined, the size of every button (on a screen with a mouse;
  touch screens keep their 44px buttons), and a colour of its own for the main button, in light and in dark.
- The editor is easier to find your way in: the colours are grouped (Brand, Backgrounds, Text and lines, Status),
  "Make dark from light" and "Build from accent" are at the top of Colours, Readability shows light and dark at once,
  the console's colours are on Colours and its font on Fonts, and the tab is called Shapes. On Shapes the live
  preview shows the parts themselves, and pointing at a part's row marks it in the preview.
- Built-in themes always look as the installed version draws them, also before an admin opens Themes after an update.
- Thanks to belzebub58 for the ideas behind the Belzebub58 theme, the player count at the top left and the Server cards options (hiding the title, the full-width overview).

## 2.0.0-beta.3

- **Server cards: Picture** (Shapes, with Simplify): each server's background picture fills its card on the overview's
  grid, sharp and full size, with frosted badges and CPU/RAM; an offline server keeps its picture, greyed.
- Thanks to belzebub58 for the idea behind the Picture server cards.

## 2.0.0-beta.2

- The admin menu's group headings, the health bar under it and the phone's bottom bar use the theme's heading font.
- **Status page**: a new switch puts the default theme on Simplify's public status page, in light and dark as the
  visitor's device prefers. Off by default; it shows with a Simplify that has the status page hook.

## 2.0.0-beta.1

- First version on the Hub: your own themes for the panel, with colours for light and dark, a background, fonts (bundled or
  uploaded), shapes and console colours with Simplify, a live preview, ready-made themes, export and import, and
  **My theme** for everyone when **Let people pick** is on.
- Moving background effects (shooting stars, snow, fireflies, rain, aurora, bubbles) with amount, speed, size,
  strength, glow, direction and colour.
- A gradient editor: 2 to 6 colours with blend points, linear, radial or conic, angle, centre and a seamless repeat,
  one gradient for light and one for dark.
- Over a gradient or picture, Simplify's admin pages sit on one card with a matching title bar; the editor's tabs and
  preview stay in sight while it scrolls.
- Light and dark each have their own background (plain, gradient or picture). The title bar says when the theme you
  edit is not the one people see, with Make default; pictures and fonts a theme uses are marked In use.
- The ⋯ menu shows its words, Repeat off puts the colours back, and theme tiles follow light or dark.
