# Design system of the screens

All screens of Blocklify AI in the admin area share `assets/app.css`. The values stand at its top as custom properties.
Use them instead of numbers; a new screen then looks like the others, in light and dark.

## Values

| What | Names | When |
| --- | --- | --- |
| Surfaces | `--ground`, `--card`, `--raise`, `--hover`, `--well` | Page, card on it, menu above it, row under the pointer, groove of a segmented control |
| Text | `--ink`, `--soft-ink` | What is read first, and what explains it |
| Lines | `--line`, `--line-strong` | Between things, and around what can be filled in or pressed |
| Accent | `--accent`, `--accent-ink`, `--on-accent`, `--tint` | Main action, links, text on the accent, what is chosen |
| States | `--good`, `--bad`, `--warn` with `-bg`, `--info-bg` | Badges and notices, never decoration |
| Text sizes | `--t-xs` 12, `--t-sm` 13, `--t` 14, `--t-md` 16, `--t-lg` 20, `--t-xl` 26 | Note, label, text, title of a card, of a window, of a page |
| Weights | 400, 500, 600 | Text, labels and buttons, titles |
| Corners | `--r-1` 6, `--r-2` 8, `--r-3` 12, `--r-4` 16 | Small parts, controls, cards, windows |
| Controls | `--h-sm` 32, `--h` 38 | Height of buttons and fields |
| Shadows | `--shadow-1`, `--shadow-2`, `--shadow-3` | Resting, lifted, floating |

Space goes in steps of 4: 4, 8, 12, 16, 20, 24, 32.

## Parts

They are in `resources/app/ui.jsx`: `Button`, `Card`, `Notice`, `Empty`, `Badge`, `Field`, `Text`, `Select`, `Toggle`,
`Choice`, `Range`, `Dialog`, `Confirm`, `Menu`, `Mini`, `Icon`.

- A page uses the whole width of the window. Only running text and fields have a limit, so that lines stay readable; what
  is left over goes to more columns and larger pictures.
- One primary button on a screen or in a window. Everything else is plain or ghost.
- Content stands on a `Card`, not on the ground. `is-rows` puts the question left and the answer right, and one below the
  other on a phone.
- An empty place says what belongs there and has the button that begins it.
- An error says what can be done. The words of a server stand folded below.
- Each part has a visible focus, works with the keyboard, and fits 320 pixels.
- Properties for direction are logical (`margin-inline-start`), so right-to-left needs no second file.
