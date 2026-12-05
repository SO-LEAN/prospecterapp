# Design system

This document states the rules in force. The decision records (`docs/adr`) explain why: read them only for that, or before changing a rule (ADR 0090).

The art direction is « Le Filon »: warm paper, deep ink, petrol for the primary, and gold kept for what has value. Each color has a job: it says a channel, a status or a kind of day, never decoration. The style has generous spacing, and light and dark themes. The logo is a gold nugget on a petrol tile. The design system is built on Tailwind CSS 4 and shadcn/ui.

## Principles

- Semantic tokens only: components use `bg-card`, `text-muted-foreground`, `border`, `bg-primary`…, never raw palette colors (`bg-blue-500`). Changing a token restyles the whole app, in both themes.
- Accessible by default: Radix primitives (focus management, keyboard, ARIA), visible focus rings, labels wired to inputs (`shared/ui/form/field.tsx`), sufficient contrast in both themes.
- Every clickable area shows the hand cursor through the base rule in `app/styles.css`, never through a `cursor-pointer` on each component. The rule covers buttons, the `button`, `menuitem*`, `option` and `tab` roles, `summary`, `label[for]`, checkboxes, radios and file inputs. It shows `not-allowed` when they are disabled. A clickable element that is neither a button nor a link (a card, a row) is a `<button>`, a link, or carries `role="button"`.
- Calm hierarchy: one primary action per screen, secondary actions as `outline` or `ghost` buttons, page titles through `PageHeader` (`font-display text-title`).
- Every async state is designed: skeletons shaped like the content they wait for (`PageSkeleton`, never a full-screen spinner), empty states (`EmptyState`), error states (`ErrorState`), toasts for outcomes. An empty list says what to do next: « Nouvelle organisation » when there is none yet, « Effacer la recherche » when a search finds none, « Ajouter une action » when nothing is left to process. A card that can become empty keeps its place, so the layout does not shift. A page of blocks bounds what each block shows instead of letting it scroll inside: « Aujourd’hui » shows five lines to process, five hours and three appointments, then « Voir tout (n) » unfolds the rest in place. Its grid keeps each block in its place, full or empty, two thirds beside one third on each row, and stacks them below 1280 px.
- An empty value never says « Non renseigné ». When its section offers editing, it names the gesture that fills it (« Ajouter un téléphone »), and that invitation opens the section's editor with the cursor in that value's field. Otherwise it shows a discreet dash, with « Non renseigné » kept for screen readers (`EmptyValue`, through `Detail`'s `invitation` and `field`). The section's « Modifier » puts the cursor in its first field.
- On a phone, the page is used at its own size. It never zooms. Only the maps zoom. The `viewport` in `index.html` and `touch-action: pan-x pan-y` on every element prevent the zoom, and `shared/lib/keep-the-page-from-zooming.ts` cancels Safari's gesture events. The page never scrolls sideways either. A responsive grid starts with `grid-cols-1` (`minmax(0, 1fr)`). Otherwise its implicit column takes the width of its longest truncated text.
- On a phone, below 768 px, every button is at least 44 px high, the smallest target a thumb hits without aiming. An icon button is as wide. A rule in `app/styles.css`, outside any layer, raises them over the utilities that size a button.

## Tokens

The tokens are defined in OKLCH in `apps/front/src/app/styles.css` (`:root` and `.dark`). `@theme inline` exposes them to Tailwind.

| Token | Use |
|---|---|
| `background` (paper) / `foreground` (ink) | page |
| `card`, `popover` (white) | raised surfaces |
| `primary` (petrol) | main actions, active navigation, selection |
| `link` (the primary) | links and e-mail addresses. In a list, the name that leads to a contact's or an organization's card stays in `foreground` and is underlined on hover, as in Campaigns |
| `secondary`, `muted`, `accent` | quiet surfaces, hints, icon backgrounds |
| `destructive`, `success`, `warning` | outcomes |
| `border`, `input`, `ring` | strokes and focus |
| `gold`, `gold-soft`, `gold-foreground` | what has value: the « Nouveau » button, the active page, the action to take. Never a background fill. The text on the gold is always `gold-foreground`, the gold's ink. In the dark theme, the text on `gold-soft` is the gold itself |
| `event-call`, `event-meeting`, `event-video`, `event-written`, `event-todo`, each with its `-soft` background | the family of an exchange, by its channel (calls, meetings, video calls, the written channels), and the to-dos |
| `day-weekend`, `day-holiday`, `day-holiday-soft`, `day-vacation`, `day-vacation-soft` | the calendar's context. It never carries an event on its own. The `weekend-hatching` and `holiday-hatching` utilities of `app/styles.css` hatch a weekend day and a public holiday over their background, in the calendar and the sales climate |
| `sidebar*` | the navigation panel, ink in both themes. Its texts use `sidebar-foreground` and `sidebar-muted-foreground`, never the page's muted text, which is written for the paper |
| `tile-1..10`, each with its `-foreground` | the tile that identifies an organization or a contact at a glance, when it has no logo: its initials in the tile's ink. Ten hues of « Le Filon », from red to blue and rose, none violet. The color says who it is, never a status |
| `chart-1..5` | data visualisation |

The light theme takes its values from the UI/UX audit's palette. Two rules hold for every token in `:root`, and `app/styles.test.ts` checks them with the values:

- No hue between 250° and 330°: no violet, no magenta. The hue is the HSL hue of the sRGB color, as the audit's palette gives it in hexadecimal. In OKLCH, the video calls' blue would sit at 259°.
- Body text, muted text, links, and the text on the main buttons, the accent, the danger color and the gold, and the initials on each tile, keep a contrast of at least 4.5:1 on their surface. That is why `muted-foreground` is #5E6D7A rather than the audit's #6B7A87, which reads 4.0:1 on the paper.

The dark theme is not an inverted light theme. It keeps the same hierarchy and changes only the values. `.dark` redeclares a token only when its value changes: a token that `:root` defines as a `var()` takes the dark value of the token it names. The page is night blue (#07141B), not black. The cards sit one step lighter (#0E2029), and the strokes are barely visible. The primary turns to petrol 400 (#2CB5BD), and the gold keeps its value. Each family's tint is lighter than in the light theme, and its soft background turns dark and saturated. The calendar's context turns dark the same way. The same two rules hold for the dark theme, and `app/styles.test.ts` checks them too. The contrast rule also covers each family's tint, on its soft background and on the card, the calendar's colors on their backgrounds, and the gold on its soft background. Each tile turns dark and its initials turn light. They still keep a contrast of at least 4.5:1.

`@theme inline` also names the type, the radii, the shadows and the easings. `shared/lib/utils.ts` gives these scales to tailwind-merge, so that `cn` lets a later utility of the same group replace them. `app/styles.test.ts` checks their values.

### Type

Inter is the text font, self-hosted with its optical sizes (`@fontsource-variable/inter/opsz.css`). Inter Display is Inter at its largest optical size (`font-display`, `"opsz" 32`): the titles and the key figures. The whole page uses the variants `cv11` and `ss01`.

| Utility | Use |
|---|---|
| `font-display text-title` | a page's title: 680, 27 px, −2.2 % (`PageHeader`) |
| `font-display text-card-title` | a card's title: 650, 14.5 px (`CardTitle`) |
| `text-body` | the body text: 500, 13.5 px, on `body` |
| `text-label uppercase` | a label in spaced capitals: 700, 11 px |

Dates, hours and counters use tabular figures: `time` has them, other numbers take `tabular-nums`.

### Radii and shadows

Each kind of element has its radius: `rounded-chip` 6 px, `rounded-button` 8 px (`Button`), `rounded-field` 10 px (`Input`, `Textarea`, `SelectTrigger`), `rounded-row` 12 px, `rounded-card` 16 px (`Card`), `rounded-dialog` 18 px (`DialogContent`). The former `rounded-sm` to `rounded-xl`, from `--radius`, remain for what has no kind yet.

The shadows have three levels, tinted with the ink and never black (`--shadow-ink`): `shadow-rest` (the cards), `shadow-float` (the menus, the popovers, the select lists), `shadow-lift` (the dialogs, the side panels). `shadow-card` is the softer shadow of the organization cards in lists. An element has one border at most.

### Motion

| Gesture | Duration and curve | Effect |
|---|---|---|
| hover | 120 ms, `ease-standard` | the background changes (`Button`) |
| menu, popover, tooltip, select list | 160 ms, `ease-enter`, out on `ease-exit` | fades in and grows from 0.97 out of its trigger (`FLOATING_MOTION`) |
| dialog, side panel | 220 ms, `ease-enter`, out in 160 ms on `ease-exit` | fades in as it slides 24 px, over the page blurred by 3 px (`PANEL_MOTION`, `BACKDROP`) |
| the rows of a list's next slice | 220 ms, `ease-enter` | fade in as they rise 4 px (`ARRIVAL_MOTION`, ADR 0246) |

`shared/ui/motion.ts` holds these motions. Nothing a gesture starts lasts more than 300 ms. Under `prefers-reduced-motion`, what appears or leaves only fades: a rule of `app/styles.css` stills every variable that tw-animate-css moves (translation, scale, rotation, blur). The rows of a list's next slice are the exception: they arrive with no animation at all. Their motion runs from a script, which the stylesheet's rule cannot reach, so `useNextSlices` reads the setting through `matchMedia`.

## Theme

`shared/stores/preferences.ts` keeps the theme: `light`, `dark` or `system` (which follows the OS). The choice is persisted. A script in `index.html` applies the `dark` class before the first paint (no flash). The native controls (check boxes, radios, scroll bars, date fields) follow the app's theme, not the system's: `styles.css` sets `color-scheme` on `:root` and `.dark`. The `color-scheme` and `theme-color` metas follow it too. The script sets them before the first paint, and `useThemeClass` keeps them in sync. Maps switch between the OpenFreeMap `positron` and `dark` styles.

## Components

- `shared/ui/*`: the components written by hand, and the shadcn components (button, input, select, card, dialog, dropdown-menu, popover, sheet, tooltip, badge, avatar, skeleton, alert, separator, sonner…). They are project code: adapt them, but keep their API. Add new ones with `pnpm dlx shadcn@latest add <name>` (`components.json` makes it write into `shared/ui`), then fix the `cn` import if the generator gets it wrong. Add the new component to `apps/front/mutation/generated-files`, so that the mutation leaves it out. Take a component out of that list when you write a line of it by hand (`docs/architecture/tests.md`).
- `shared/ui/form/`: `Field` (label + control + hint/error, pinned to the top of its cell so that a row's fields stay aligned when one has a hint or an error), `CountrySelect` (French names, frequent countries first), `ImageUpload` (drag and drop, preview, client-side checks matching the API: JPEG/PNG/WebP, 2 MB).
- `shared/ui/feedback/`:
  - `FullPageMessage`, `EmptyState`;
  - `ErrorState`, a page's `errorComponent`. A failure offers « Réessayer ». A 403, for a role or a right the member lacks, is explained in French, with nothing to retry. The explanation names the right when the API gives its `reason`;
  - `NotFound`;
  - `PageError`, for a page that could not load at all because the API is unreachable. It is the root route's `errorComponent`.
- `shared/ui/event/`: how an exchange or a to-do looks wherever it shows. The colour says the channel, the material says the status, and neither says it alone: each status and each marker also has an icon, a pattern or a text, and a name for screen readers.
  - `family.ts` maps each channel to its family, once: calls, meetings, video calls, and the written channels (e-mail, SMS, LinkedIn, Malt, other), which share one tint and differ by their icon. `channel.ts` gives each channel its icon.
  - `TypeTile`: the channel's icon in a 26 px tile of its family's tint, in its status's material, the same as `EventPill`'s (`STATUS_MATERIALS` in `family.ts`): solid with a white icon while it is to come, pale once done, hatched in red once missed, outlined in dashes once cancelled. A screen that gives it the direction draws an arrow (the exchange's panel, the catalogue); an exchange's line, whose title says the direction, draws none.
  - `EventPill`: an exchange in the calendar. To come, a solid fill of its family, its text white. Done, its family's soft tint with a check. Missed, red hatching (the `missed-hatching` utility of `app/styles.css`) and a red rule. Cancelled, a dashed outline, its text grey and struck through. Late, a red edge. `StatusMark` is its status's icon, named for screen readers.
  - `ToDoPill`: a to-do. To do, a box with an amber edge. Done, filled, its text faded and struck through. Late, the same red edge. A screen where the member ticks it off passes the box that does it, drawn in place of the pill's own (the calendar).
  - The calendar's « À surveiller » box sits on `muted` with a border, its title in small capitals on `muted-foreground`, each line led by its day in bold. A line about an exchange is a button that opens it. The month's summary beside the legend is a single line in `muted-foreground`.
  - `markers.tsx`: an exchange's discreet markers, « IA », Gmail, its campaign, booked by link, « À rattacher », « À mettre en conformité » and « En retard ». `ExchangeMarkers` shows each one only when the API gives its field. `SyncMarker` says where its push into Google stands. `NonWorkingDayMarker` (`non-working-day-marker.tsx`) says « dimanche, jour non ouvré » in red on an exchange that falls on a weekend day or a public holiday, by the sales calendar.
  - Every list builds its lines on them: an exchange's line (`ExchangeLine`) and a to-do's line. « À traiter » shows a to-do on its own line (`ToDoLine`): its amber box, its amber tile, its day and hour, its text as its title, and a grey line with its contact. Its lines share columns (`shared/ui/line-columns.ts`): an exchange leaves an empty space where the box would be, and a late to-do's stripe takes its width from the line's padding. So the exchanges' and the to-dos' tiles, moments and titles line up. A record's feed shows it like an exchange (`ToDoInTheFeed`): its amber tile is its box, outlined while it is to do, filled with a check once done, with the red edge once late, then its day and hour, its text as its title, and a grey line with its contact and, for another member, « Tenue par ». A to-do due today says « aujourd’hui » in an amber badge.
  - An exchange's line reads as a sentence. Its tile comes first, then its day in bold with its hours below (`18h45 à 19h15` for an exchange to come). Its title says what happened and with whom: « Appel émis avec Camille Girard », « E-mail reçu de Camille Girard », « LinkedIn envoyé à Camille Girard », « Rendez-vous avec Camille Girard ». A missed one reads « Appel émis, manqué ». A contact who left is struck through in it, a forgotten one reads « Contact effacé ». On a contact's card, the title names no one. Its markers (« IA », booked by link, « À rattacher », « À mettre en conformité ») and the day off stay beside the title. One grey line says the rest, joined by middle dots: the organization when the list knows it, who did not answer or did not come, who cancelled it, its place, its video call's link (« Lien Meet »), « Importé de Gmail », its files, its campaign as a link, then the agenda of an exchange that is not done. The grey line fits on one line and ends with « … » when it is too long, as on a phone. Its title shows all of it on hover, including a campaign that « … » hides. The campaign has no badge there. The text of an exchange done reads in a tinted box: in full, with its line breaks, on a record's feed and in the last exchanges of the exchange's panel, and two lines at most in the other lists. A text that may hold personal data keeps its yellow ground. In a list's preview, a line reads at a glance: its tile, its day and hours and its title, without its grey line, its markers or its text box. Its text hides behind a small icon, whose hover or focus shows it in a tooltip, after its personal data warning when it has one. A record's feed reads as a timeline: one vertical rule links its lines' tiles, its parts' titles sit on it where the days start, and nothing separates or frames the lines. It shows a line's gestures on hover and on keyboard focus, and always on a touch screen (`SHOWN_ON_HOVER`); the other lists keep them in sight.
  - https://prospecter.localhost/catalogue shows them all in every state, to check them by eye in both themes. No navigation leads to it.
- `shared/forms/date-field.tsx`: the sales date picker. Its month grid paints the calendar's context with the `day-*` tokens: the weekend dimmed on `day-weekend`, a public holiday in `day-holiday` on `day-holiday-soft`, school holidays underlined in `day-vacation`. The chosen day and the chosen time take the primary. A time slot already taken is struck through on `muted`. Each day's accessible name says what its colour says. The warning under a moment chosen on a non-working day (`non-working-day-warning.tsx`) sits on `day-holiday-soft` with a `day-holiday` border and icon, and its text on `foreground`.
- `shared/ui/map/geo-map.tsx`: a lazy MapLibre map with avatar markers, fitted to show all of them.
- `shared/ui/unlocated-badge.tsx`: "Non géolocalisée" next to an address that the geocoder could not place. It uses the `warning` token on the stroke and the icon, and `foreground` on the text for contrast. `ExplainedUnlocatedBadge` explains why on hover, focus or press. `UnlocatedBadge` stands alone inside a link (a list card).
- `shared/ui/organization-avatar.tsx`: `OrganizationAvatar`, an organization at a glance wherever it shows: its logo, or else its initials on its tile (`tileOf` in `shared/lib/tile.ts`, from a hash of its id, so a rename keeps it). A contact's picture wins over their initials the same way, which take the same palette (`shared/ui/contact-avatar.tsx`: `ContactAvatar`).
- `shared/ui/page-header.tsx`, `page-skeleton.tsx`.
- `shared/ui/feed-and-rail.tsx`: a card's body, its feed in the middle and its rail beside it, a 384 px column on the right from 1280 px up, under the feed on a narrower screen (`FeedAndRail`, `Rail`). An organization's card holds its contacts, its details and its observations in the rail. A contact's card holds their details, their organizations, their name, their job title and their tags. There, the forms for the contact details and the job title lay their fields in one column. A one-column form is a flex column, never a one-column grid: a field that spans two columns, such as the links, would add a second one. A card's gestures sit in its header, « Noter » as the primary, « Planifier » and « Action » as `outline`, each with its key, then « … » for the secondary gestures.
- `shared/ui/kbd.tsx`: `Kbd`, a shortcut's key shown in a button (« Noter un échange L »). Screen readers skip it, and the button names its shortcut with `aria-keyshortcuts`. `KbdOf` shows a gesture's key only where the gesture has one, and nothing otherwise.
- `shared/ui/undo-toast.ts`: `useUndoToast`, the message at the bottom of the screen that tells a gesture's outcome, with « Annuler » for 6 seconds when the gesture can be undone. Escape and the cross close a toast without undoing anything (`Toaster`).
- `shared/ui/icons-provider.tsx`: `IconsProvider`, at the app's root, draws every lucide icon with a 1.75 px stroke.
- `app/layout/`: the app shell, as the audit draws it:
  - the ink sidebar, 232 px wide (`w-58`), folded to its icons on 64 px (`w-16`), each folded entry named by a tooltip. The folded state is a device preference, kept with the theme. The sidebar shows the logo, then my account's name, then « Rechercher, agir… », which opens the palette, then the navigation. A gold mark at the left of an entry says the page shown. Its foot holds « Réglages » and my avatar, whose menu offers « Réglages », the theme, the architecture where the instance serves it, and the sign-out;
  - the mobile sheet, which holds the same navigation;
  - below 768 px, the tab bar at the foot of the screen (`tab-bar.tsx`), in place of the sidebar: « Aujourd'hui », « Agenda », a round gold « + » that opens the creations of « Nouveau », « Organisations » and « Contacts ». A gold mark above a tab says the page shown. Each tab is 56 px high. The bar keeps inside the screen's safe area (`viewport-fit=cover` in `index.html`, `env(safe-area-inset-*)`), and the page leaves room for it at its foot. `--tab-bar` (`app/styles.css`) names the height it takes on a phone: what sticks to the foot of a page sticks above it (`bottom-[var(--tab-bar,0px)]`);
  - the page, in `<main>`: a 32 px gutter on each side (16 px on a phone), then the content, which takes the width the screen leaves up to 1600 px (`max-w-400`) and stays centred beyond it. A screen only gains that width: its tables, its cards and its calendar stretch with it. A creation form keeps its reading width (`max-w-3xl`, « Nouvelle organisation », « Nouveau contact »), and so do the settings (`max-w-2xl`). `e2e/app-shell.spec.ts` measures these widths, since only a browser lays them out;
  - the top bar, 52 px high (`h-13`), sticky and blurred. It shows the breadcrumb (my account, then the section of the page shown, a link back to it from a page inside it), the current day with its week (« mar. 17 nov. · S47 », `formatDayAndWeek`), and « Nouveau » in gold.
  - the ⌘K palette (`command-palette.tsx`). ⌘K, Ctrl K or « Rechercher, agir… » opens it from any page. It sends the two searches the lists run, the prospected organizations and the contacts, once the member pauses their typing (`useDebouncedValue`), and none before the member types. It shows what they find in two sections, then the sidebar's pages that my account reaches (`reaches`) and whose names have a word starting with the text. Before the member types, « Consultées récemment » comes first: the last five cards the tab viewed, the latest first (`app/layout/recently-viewed.ts`, ADR 0245). Each card shows the name its page shows, read through that page's query, and a card the API no longer serves is left out. The pages wait for these reads, so that the latest card is the active one. Typing replaces the cards with what the searches find. When the text holds at least six digits, the palette also asks the API who has that phone number, as typed: the API reads every way of writing it. « Appelant » then comes first and shows the organizations and the contacts that have the number, as results like the others. A contact there shows their organization right after their name, then their job: the organization tells who calls, and the active result's gestures would cut it off after a long job. Each result's tooltip shows its whole line. When nobody has it, the section says so and offers « Nouveau contact ». The palette asks only when the contacts list carries `recognizeCaller`, which PersonalData offers only to a member who may manage personal data (ADR 0240). The palette reads that list's first slice to learn it. The arrows and Enter open the chosen card or page. The active organization or contact shows the gestures it offers, each with its key: Alt L notes an exchange, Alt P plans one, Alt A notes a to-do. Below 640 px, the palette hides them: a phone has no Alt key, and the result needs the room. A gesture shows only when the result's timeline or to-dos carry its link (`useGesturesOffered`, which reads them once the result is active). Its key opens the existing dialog (`ExchangeWith`, `ToDoForTheOrganization`, `ToDoForTheContact`), its contact or organization already chosen, and the palette closes. `ToDoForTheContact` names its contact (« Pour Sophie Safra »), as the contacts list names them: no card shows who the to-do is for. The keys take Alt so that a letter typed in the field stays in the search. Alt with Ctrl or ⌘ starts nothing: Windows reports AltGr as Ctrl and Alt. On macOS, Option composes another character (« ¬ » for L, « π » for P, « å » or « æ » for A), and the palette reads the letter from it. The key's code would not do: it names the key's position on a QWERTY keyboard, and a French Mac has its Q where QWERTY has its A. Its help text says what the search reads: the start of the names and the emails, nothing more. It is built on cmdk, through `shared/ui/command.tsx`.

## Logo

The logo is a white vein that climbs towards a gold nugget, on a petrol tile (`#0E7C84`, nugget `#F5B32E`, the ground under the vein white at 18 % opacity). It has one version, which reads on paper and on ink: its colors are fixed and follow no theme. Only the word « Prospecter » beside it, text in the app's font, takes the theme's foreground. `BrandMark` (`app/layout/brand.tsx`) draws it. The same drawing is the front's `public/favicon.svg`, the tab icon. It is also the API's doc icon (`App\Doc\ShowFavicon`). A logo change goes in all three. `site.webmanifest` takes the tile's color as its `theme_color`. The PNG icons are generated from the SVG once, then committed:

```sh
docker compose run --rm --no-deps -w /var/www/src/apps/front/public node sh -c '
  x="npx --yes sharp-cli@6.1.0 --density 600 -i favicon.svg"
  $x -o favicon-32.png resize 32 32
  $x -o apple-touch-icon.png resize 148 148 -- extend 16 16 16 16 --background "#ffffff" -- flatten --background "#ffffff"
  $x -o icon-192.png resize 160 160 -- extend 16 16 16 16 --background "#ffffff" -- flatten --background "#ffffff"
  $x -o icon-512.png resize 428 428 -- extend 42 42 42 42 --background "#ffffff" -- flatten --background "#ffffff"'
```

## Icons and texts

The icons come from lucide-react, with a 1.75 px stroke (`IconsProvider`). They are `size-4` in buttons and `size-[18px]` in navigation, and `aria-hidden` when next to a text. All texts go through i18n (`shared/i18n/fr.ts`).
