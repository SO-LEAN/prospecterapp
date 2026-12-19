import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import {
  contrastBetween,
  luminanceOf,
  READABLE_GRAPHIC_CONTRAST,
  READABLE_TEXT_CONTRAST,
} from '@/test/contrast'

/** Read from the disk, from the front's root where Vitest runs: Vitest empties a stylesheet it imports, even as `?raw`. */
const styles = readFileSync('src/app/styles.css', 'utf8')

/** The light theme's tokens, as `:root` declares them. */
const LIGHT_THEME = declarationsOf(blockOf(':root'))

/**
 * The dark theme's tokens: `.dark` overrides `:root` on the same element.
 * A token that `.dark` does not redeclare resolves its `var()` among the dark values.
 */
const DARK_THEME: Theme = new Map([...LIGHT_THEME, ...declarationsOf(blockOf('.dark'))])

/** What `@theme inline` gives Tailwind, as `bg-*`, `text-*` and `border-*` utilities. */
const TAILWIND_THEME = declarationsOf(blockOf('@theme inline'))

/** What the page does when the member's system asks for less motion. */
const REDUCED_MOTION = declarationsOf(blockOf('@media (prefers-reduced-motion: reduce)'))

/** One step of an sRGB channel: the rounding of an OKLCH value written with three decimals. */
const ROUNDING = 1

/** The audit's forbidden zone, in HSL hues of the sRGB colors, as its palette gives them in hexadecimal. */
const VIOLET_AND_MAGENTA = { from: 250, to: 330 }

const EVENT_FAMILIES = ['call', 'meeting', 'video', 'written', 'todo']

/** The tiles that identify an organization or a contact at a glance, as `:root` declares them. */
const TILES = Array.from(LIGHT_THEME.keys()).filter((token) => /^--tile-\d+$/.test(token))

/** Each tile's initials on the tile. */
const INITIALS_ON_THE_TILES = TILES.map((tile) => [`${tile}-foreground`, tile])

/** The tint of each school holiday zone, as the calendar and the sales climate draw it. */
const ZONE_TOKENS = ['--zone-a', '--zone-b', '--zone-c']

/** How warm a relation is, from an open opportunity to no exchange held, as a dot beside its label. */
const TEMPERATURE_TOKENS = ['hot', 'warm', 'mild', 'cool', 'cold', 'none'].map(
  (each) => `--temperature-${each}`,
)

/** How far apart two zones' hues sit, in degrees, so that their bands never read as one. */
const DISTINCT_HUES = 45

/** A comma between two layers of a shadow: the next layer starts with its offset. */
const SHADOW_LAYERS = /,\s*(?=-?\d)/

type Channels = [number, number, number]

type Theme = Map<string, string>

describe('the « Le Filon » light theme', () => {
  it.each([
    ['--background', '#F6F4EF'],
    ['--foreground', '#0C1F2A'],
    ['--primary', '#0B6E75'],
    ['--accent', '#DDF0EF'],
    ['--ring', '#0B6E75'],
    ['--destructive', '#D5311F'],
    ['--chart-5', '#50647A'],
    ['--sidebar', '#0B1E28'],
  ])('gives %s the value of the audit, %s', (token, hex) => {
    expectTheColor(LIGHT_THEME, token, hex)
  })

  it.each([
    ['--card', '#FFFFFF'],
    ['--popover', '#FFFFFF'],
    ['--secondary', '#EFECE5'],
    ['--secondary-foreground', '#0C1F2A'],
    ['--muted', '#EFECE5'],
    ['--muted-foreground', '#5E6D7A'],
    ['--accent-foreground', '#075158'],
    ['--success', '#0F9467'],
    ['--border', '#E7E3DA'],
    ['--input', '#DED9CE'],
    ['--chart-1', '#0B6E75'],
  ])('takes %s from the palette, %s', (token, hex) => {
    expectTheColor(LIGHT_THEME, token, hex)
  })

  it.each([
    ['--gold', '#F0A51B'],
    ['--gold-soft', '#FFF3D6'],
    ['--event-call', '#0F9467'],
    ['--event-call-soft', '#DCF5EA'],
    ['--event-meeting', '#E8502F'],
    ['--event-meeting-soft', '#FFE7E0'],
    ['--event-video', '#2477F2'],
    ['--event-video-soft', '#E1EDFF'],
    ['--event-written', '#50647A'],
    ['--event-written-soft', '#E8EDF2'],
    ['--event-todo', '#C98600'],
    ['--event-todo-soft', '#FFF1CC'],
    ['--day-weekend', '#F0EDE6'],
    ['--day-holiday', '#C2410C'],
    ['--day-holiday-soft', '#FFEDE3'],
    ['--day-vacation', '#B7791F'],
    ['--day-vacation-soft', '#FFF6DA'],
  ])('adds %s, %s', (token, hex) => {
    expectTheColor(LIGHT_THEME, token, hex)
  })

  it('writes the text on the gold in the ink of the gold, #2A1B00', () => {
    expectTheColor(LIGHT_THEME, '--gold-foreground', '#2A1B00')
  })

  it('gives the links the primary color', () => {
    expect(LIGHT_THEME.get('--link')).toBe('var(--primary)')
  })

  it.each([
    ['--foreground', '--background'],
    ['--foreground', '--card'],
    ['--muted-foreground', '--background'],
    ['--muted-foreground', '--card'],
    ['--muted-foreground', '--muted'],
    ['--sidebar-foreground', '--sidebar'],
    ['--sidebar-muted-foreground', '--sidebar'],
    ['--sidebar-accent-foreground', '--sidebar-accent'],
    ['--link', '--background'],
    ['--link', '--card'],
    ['--primary-foreground', '--primary'],
    ['--accent-foreground', '--accent'],
    ['--destructive-foreground', '--destructive'],
    ['--gold-foreground', '--gold'],
    ['--gold-foreground', '--gold-soft'],
    ['--super-administrator-foreground', '--super-administrator'],
  ])('keeps %s readable on %s', (text, surface) => {
    expectReadable(LIGHT_THEME, text, surface)
  })

  it.each([
    '--link',
    '--gold',
    '--gold-soft',
    '--gold-foreground',
    ...EVENT_FAMILIES.flatMap((family) => [`--event-${family}`, `--event-${family}-soft`]),
    '--day-weekend',
    '--day-holiday',
    '--day-holiday-soft',
    '--day-vacation',
    '--day-vacation-soft',
    '--sidebar-muted-foreground',
    '--super-administrator',
    '--super-administrator-foreground',
  ])('gives Tailwind %s as a color', (token) => {
    expect(TAILWIND_THEME.get(`--color-${token.slice(2)}`)).toBe(`var(${token})`)
  })

  it.each(colorTokens(LIGHT_THEME))('keeps %s out of the violets and the magentas', (token) => {
    expectOutOfTheVioletsAndTheMagentas(LIGHT_THEME, token)
  })
})

describe('the « Le Filon » dark theme', () => {
  it.each([
    ['--background', '#07141B'],
    ['--foreground', '#EAF1F4'],
    ['--card', '#0E2029'],
    ['--popover', '#0E2029'],
    ['--primary', '#2CB5BD'],
    ['--ring', '#2CB5BD'],
    ['--accent', '#0F3A40'],
    ['--destructive', '#FF6B57'],
    ['--sidebar', '#050F14'],
    ['--chart-5', '#9FB2C4'],
    ['--event-call', '#34C792'],
    ['--event-video', '#5B9DFF'],
    ['--event-meeting', '#FF7A5C'],
  ])('gives %s the value of the audit, %s', (token, hex) => {
    expectTheColor(DARK_THEME, token, hex)
  })

  it.each([
    ['--border', '#1A2E38'],
    ['--input', '#223843'],
    ['--secondary', '#142A34'],
    ['--muted', '#142A34'],
    ['--sidebar-accent', '#142A34'],
    ['--sidebar-border', '#12242D'],
    ['--muted-foreground', '#9AACB8'],
    ['--accent-foreground', '#A8E6E8'],
    ['--primary-foreground', '#07141B'],
    ['--success', '#34C792'],
    ['--warning', '#F2B33D'],
  ])('takes %s from the dark palette, %s', (token, hex) => {
    expectTheColor(DARK_THEME, token, hex)
  })

  it.each([
    ['--foreground', '--background'],
    ['--foreground', '--card'],
    ['--muted-foreground', '--background'],
    ['--muted-foreground', '--card'],
    ['--muted-foreground', '--muted'],
    ['--muted-foreground', '--sidebar'],
    ['--sidebar-foreground', '--sidebar'],
    ['--sidebar-muted-foreground', '--sidebar'],
    ['--sidebar-accent-foreground', '--sidebar-accent'],
    ['--link', '--background'],
    ['--link', '--card'],
    ['--primary-foreground', '--primary'],
    ['--accent-foreground', '--accent'],
    ['--destructive-foreground', '--destructive'],
    ['--gold-foreground', '--gold'],
    ['--gold', '--gold-soft'],
    ['--super-administrator-foreground', '--super-administrator'],
    ...EVENT_FAMILIES.flatMap((family) => [
      [`--event-${family}`, `--event-${family}-soft`],
      [`--event-${family}`, '--card'],
    ]),
    ['--day-holiday', '--day-holiday-soft'],
    ['--foreground', '--day-holiday-soft'],
    ['--day-vacation', '--day-vacation-soft'],
    ['--foreground', '--day-vacation-soft'],
    ['--foreground', '--day-weekend'],
  ])('keeps %s readable on %s', (text, surface) => {
    expectReadable(DARK_THEME, text, surface)
  })

  it.each(colorTokens(DARK_THEME))('keeps %s out of the violets and the magentas', (token) => {
    expectOutOfTheVioletsAndTheMagentas(DARK_THEME, token)
  })

  it.each(EVENT_FAMILIES)('lightens the tint of the family %s', (family) => {
    const tint = `--event-${family}`
    expect(luminanceOf(channelsOf(DARK_THEME, tint))).toBeGreaterThan(
      luminanceOf(channelsOf(LIGHT_THEME, tint)),
    )
  })
})

describe('the « Le Filon » tiles', () => {
  it('offers between 8 and 12 tiles, enough to tell the organizations of a list apart', () => {
    expect(TILES.length).toBeGreaterThanOrEqual(8)
    expect(TILES.length).toBeLessThanOrEqual(12)
  })

  it.each(INITIALS_ON_THE_TILES)('keeps %s readable on %s in the light theme', (text, surface) => {
    expectReadable(LIGHT_THEME, text, surface)
  })

  it.each(INITIALS_ON_THE_TILES)('keeps %s readable on %s in the dark theme', (text, surface) => {
    expectReadable(DARK_THEME, text, surface)
  })

  it.each(INITIALS_ON_THE_TILES)('darkens the tile %s in the dark theme', (_, tile) => {
    expect(luminanceOf(channelsOf(DARK_THEME, tile))).toBeLessThan(luminanceOf(channelsOf(LIGHT_THEME, tile)))
  })

  it.each(INITIALS_ON_THE_TILES.flat())('gives Tailwind %s as a color', (token) => {
    expect(TAILWIND_THEME.get(`--color-${token.slice(2)}`)).toBe(`var(${token})`)
  })
})

describe('the « Le Filon » school holiday zones', () => {
  const THEMES: Record<string, Theme> = { light: LIGHT_THEME, dark: DARK_THEME }

  it.each(ZONE_TOKENS.flatMap((zone) => [zone, `${zone}-soft`]))('gives Tailwind %s as a color', (token) => {
    expect(TAILWIND_THEME.get(`--color-${token.slice(2)}`)).toBe(`var(${token})`)
  })

  it.each(Object.keys(THEMES).flatMap((theme) => ZONE_TOKENS.map((zone) => [theme, zone])))(
    'keeps the text readable on the %s theme’s band of %s',
    (theme, zone) => {
      expectReadable(THEMES[theme] as Theme, '--foreground', `${zone}-soft`)
    },
  )

  it.each(
    Object.keys(THEMES).flatMap((theme) =>
      ZONE_TOKENS.flatMap((zone) => [
        [theme, zone, `${zone}-soft`],
        [theme, zone, '--card'],
      ]),
    ),
  )('keeps the %s theme’s %s visible on %s', (theme, zone, surface) => {
    const colors = THEMES[theme] as Theme
    expect(contrastBetween(channelsOf(colors, zone), channelsOf(colors, surface))).toBeGreaterThanOrEqual(
      READABLE_GRAPHIC_CONTRAST,
    )
  })

  it.each(Object.keys(THEMES))('gives each zone a hue of its own in the %s theme', (theme) => {
    const hues = ZONE_TOKENS.map((zone) => hueOf(channelsOf(THEMES[theme] as Theme, zone)))
    for (const [index, hue] of hues.entries()) {
      for (const other of hues.slice(index + 1)) {
        expect(distanceBetweenHues(hue, other), `${hues}`).toBeGreaterThanOrEqual(DISTINCT_HUES)
      }
    }
  })
})

describe('the « Le Filon » temperatures', () => {
  const THEMES: Record<string, Theme> = { light: LIGHT_THEME, dark: DARK_THEME }

  it.each(TEMPERATURE_TOKENS)('gives Tailwind %s as a color', (token) => {
    expect(TAILWIND_THEME.get(`--color-${token.slice(2)}`)).toBe(`var(${token})`)
  })

  it.each(Object.keys(THEMES).flatMap((theme) => TEMPERATURE_TOKENS.map((token) => [theme, token])))(
    'keeps the %s theme’s dot of %s visible on the card',
    (theme, token) => {
      const colors = THEMES[theme] as Theme
      expect(contrastBetween(channelsOf(colors, token), channelsOf(colors, '--card'))).toBeGreaterThanOrEqual(
        READABLE_GRAPHIC_CONTRAST,
      )
    },
  )

  it.each(
    Object.keys(THEMES).flatMap((theme) =>
      TEMPERATURE_TOKENS.flatMap((token) => [
        [theme, token, '--accent'],
        [theme, token, '--background'],
      ]),
    ),
  )('keeps the %s theme’s dot of %s visible on a temperature filter’s ground, %s', (theme, token, ground) => {
    const colors = THEMES[theme] as Theme
    expect(contrastBetween(channelsOf(colors, token), channelsOf(colors, ground))).toBeGreaterThanOrEqual(
      READABLE_GRAPHIC_CONTRAST,
    )
  })

  it.each(Object.keys(THEMES))('keeps the cold blue darker than the cool blue in the %s theme', (theme) => {
    const colors = THEMES[theme] as Theme
    expect(luminanceOf(channelsOf(colors, '--temperature-cold'))).toBeLessThan(
      luminanceOf(channelsOf(colors, '--temperature-cool')),
    )
  })
})

describe('the « Le Filon » type', () => {
  it('loads Inter with its optical sizes, self-hosted', () => {
    expect(styles).toContain('@import "@fontsource-variable/inter/opsz.css";')
  })

  it('gives Tailwind Inter Display, Inter at its largest optical size', () => {
    expect(TAILWIND_THEME.get('--font-display')).toBe(TAILWIND_THEME.get('--font-sans'))
    expect(TAILWIND_THEME.get('--font-display--font-variation-settings')).toBe('"opsz" 32')
  })

  it.each([
    ['title', '27px', '680', '-0.022em'],
    ['card-title', '14.5px', '650', undefined],
    ['body', '13.5px', '500', undefined],
    ['label', '11px', '700', '0.08em'],
  ])('sets the text-%s at %s, weight %s, letter spacing %s', (style, size, weight, letterSpacing) => {
    expect(TAILWIND_THEME.get(`--text-${style}`)).toBe(size)
    expect(TAILWIND_THEME.get(`--text-${style}--font-weight`)).toBe(weight)
    expect(TAILWIND_THEME.get(`--text-${style}--letter-spacing`)).toBe(letterSpacing)
  })

  it('writes the page in the body text', () => {
    expect(blockOf('body')).toContain('text-body')
  })

  it('writes the dates and the hours in tabular figures', () => {
    expect(blockOf('time')).toContain('tabular-nums')
  })
})

describe('the « Le Filon » matter', () => {
  it.each([
    ['chip', '6px'],
    ['button', '8px'],
    ['field', '10px'],
    ['row', '12px'],
    ['card', '16px'],
    ['dialog', '18px'],
  ])('rounds a %s by %s', (element, radius) => {
    expect(TAILWIND_THEME.get(`--radius-${element}`)).toBe(radius)
  })

  it('takes the shadows from the ink, never from the black', () => {
    expect(LIGHT_THEME.get('--shadow-ink')).toBe(LIGHT_THEME.get('--foreground'))
  })

  it.each(['rest', 'float', 'lift', 'card'])('tints the %s shadow with the ink', (level) => {
    const layers = TAILWIND_THEME.get(`--shadow-${level}`)?.split(SHADOW_LAYERS) ?? []
    expect(layers.length).toBeGreaterThan(0)
    for (const layer of layers) {
      expect(layer).toMatch(/color-mix\(in oklch, var\(--shadow-ink\) \d+%, transparent\)$/)
    }
  })

  it('raises each shadow level higher than the one before', () => {
    const [rest, float, lift] = ['rest', 'float', 'lift'].map((level) => deepestBlurOf(`--shadow-${level}`))
    expect(rest).toBeLessThan(float ?? 0)
    expect(float).toBeLessThan(lift ?? 0)
  })

  it('outlines a logo with a 1 px white contour that follows its shape, on each of its four sides', () => {
    const contour = blockOf('@utility white-contour')

    expect(contour).toMatch(
      /filter:\s*drop-shadow\(1px 0 0 white\)\s+drop-shadow\(-1px 0 0 white\)\s+drop-shadow\(0 1px 0 white\)\s+drop-shadow\(0 -1px 0 white\);/,
    )
  })
})

describe('the « Le Filon » motion', () => {
  it.each(['standard', 'enter', 'exit'])('gives Tailwind the %s easing', (curve) => {
    expect(TAILWIND_THEME.get(`--ease-${curve}`)).toMatch(/^cubic-bezier\(/)
  })

  it('stills them outside any layer, where the utilities cannot win over it', () => {
    expect(depthOf('@media (prefers-reduced-motion: reduce)')).toBe(0)
  })

  it.each(movesOfTheAnimations())(
    'only fades under prefers-reduced-motion: %s stays %s',
    (variable, still) => {
      expect(REDUCED_MOTION.get(variable)).toBe(still)
    },
  )
})

describe('the targets on a phone', () => {
  const ON_A_PHONE = '@media (width < 48rem)'
  const PHONE = ruleOf(ON_A_PHONE)

  it('raises every button to 44 px, outside any layer, where the utilities cannot win over it', () => {
    expect(depthOf(ON_A_PHONE)).toBe(0)
    expect(PHONE).toMatch(/\[data-slot="button"\] \{\s*min-height: 2\.75rem;/)
  })

  it('names the height the tab bar takes at the foot of the screen, its 56 px tabs over the safe area', () => {
    expect(PHONE).toMatch(/:root \{\s*--tab-bar: calc\(3\.5rem \+ env\(safe-area-inset-bottom\)\);/)
  })

  it('widens an icon button to 44 px too, so that it stays square', () => {
    expect(PHONE).toMatch(/\[data-slot="button"\]\[data-size\^="icon"\] \{\s*min-width: 2\.75rem;/)
  })
})

/**
 * What the enter and exit animations of tw-animate-css move, opacity aside, with the value that keeps it still: the
 * initial value it declares.
 */
function movesOfTheAnimations() {
  const animations = readFileSync('node_modules/tw-animate-css/dist/tw-animate.css', 'utf8')
  return Array.from(
    animations.matchAll(/@property (--tw-(?:enter|exit)-[\w-]+)\{[^}]*initial-value:([^;}]+)/g),
    ([, variable = '', still = '']) => [variable, still],
  ).filter(([variable]) => !variable?.endsWith('-opacity'))
}

function deepestBlurOf(shadow: string) {
  const blurs = Array.from(TAILWIND_THEME.get(shadow)?.matchAll(/\S+ \S+ (\d+)px/g) ?? [], ([, blur]) =>
    Number(blur),
  )
  return Math.max(...blurs)
}

function expectOutOfTheVioletsAndTheMagentas(theme: Theme, token: string) {
  const hue = hueOf(channelsOf(theme, token))
  expect(hue < VIOLET_AND_MAGENTA.from || hue > VIOLET_AND_MAGENTA.to, `${token} has the hue ${hue}°`).toBe(
    true,
  )
}

function expectReadable(theme: Theme, text: string, surface: string) {
  expect(contrastBetween(channelsOf(theme, text), channelsOf(theme, surface))).toBeGreaterThanOrEqual(
    READABLE_TEXT_CONTRAST,
  )
}

function expectTheColor(theme: Theme, token: string, hex: string) {
  const expected = channelsOfHex(hex)
  const actual = channelsOf(theme, token)
  actual.forEach((channel, index) => {
    expect(
      Math.abs(channel - (expected[index] ?? 0)),
      `${token} is ${actual} instead of ${expected}`,
    ).toBeLessThanOrEqual(ROUNDING)
  })
}

/** How many blocks of the stylesheet hold a rule: 0 for a rule at its top level. */
function depthOf(rule: string) {
  const before = styles.slice(0, styles.indexOf(`${rule} {`))
  return before.split('{').length - before.split('}').length
}

/** A rule whole, its nested rules included, up to the brace that closes it. */
function ruleOf(rule: string) {
  const start = styles.indexOf(`${rule} {`)
  let depth = 0
  for (let at = styles.indexOf('{', start); at < styles.length; at++) {
    if (styles[at] === '{') depth++
    if (styles[at] === '}' && --depth === 0) return styles.slice(start, at + 1)
  }
  return ''
}

function blockOf(selector: string) {
  const start = styles.indexOf(`${selector} {`)
  return styles.slice(start, styles.indexOf('}', start))
}

function declarationsOf(block: string): Theme {
  return new Map(
    Array.from(block.matchAll(/(--[\w-]+):\s*([^;]+);/g), ([, name = '', value = '']) => [
      name,
      value.trim(),
    ]),
  )
}

function channelsOf(theme: Theme, token: string): Channels {
  if (!theme.has(token)) {
    throw new Error(`${token} is not declared`)
  }
  const value = resolved(theme, token)
  return value.startsWith('#') ? channelsOfHex(value) : channelsOfOklch(value)
}

function colorTokens(theme: Theme) {
  return Array.from(theme.keys()).filter((token) => isAColor(resolved(theme, token)))
}

/** The token's value, each `var()` resolved in the same theme, as the browser does on the element holding the theme. */
function resolved(theme: Theme, token: string): string {
  const value = theme.get(token) ?? ''
  const reference = /^var\((--[\w-]+)\)$/.exec(value)?.[1]
  return reference === undefined ? value : resolved(theme, reference)
}

function isAColor(value: string) {
  return value.startsWith('#') || value.startsWith('oklch(')
}

function hueOf([red, green, blue]: Channels) {
  const highest = Math.max(red, green, blue)
  const spread = highest - Math.min(red, green, blue)
  if (spread === 0) {
    return 0
  }
  const sector =
    highest === red
      ? (green - blue) / spread + 6
      : highest === green
        ? (blue - red) / spread + 2
        : (red - green) / spread + 4
  return Math.round((sector * 60) % 360)
}

/** The shorter way round the hue circle between two hues. */
function distanceBetweenHues(one: number, other: number) {
  const distance = Math.abs(one - other)
  return Math.min(distance, 360 - distance)
}

function channelsOfHex(hex: string): Channels {
  return [1, 3, 5].map((start) => Number.parseInt(hex.slice(start, start + 2), 16)) as Channels
}

/** CSS Color 4's conversion of `oklch(L C H)` to sRGB, through OKLab and linear sRGB. */
function channelsOfOklch(value: string): Channels {
  const match = /^oklch\(([\d.]+) ([\d.]+) ([\d.]+)\)$/.exec(value)
  if (match === null) {
    throw new Error(`${value} is not an oklch() color`)
  }
  const [lightness, chroma, hue] = match.slice(1).map(Number) as Channels
  const a = chroma * Math.cos((hue * Math.PI) / 180)
  const b = chroma * Math.sin((hue * Math.PI) / 180)
  const l = (lightness + 0.3963377774 * a + 0.2158037573 * b) ** 3
  const m = (lightness - 0.1055613458 * a - 0.0638541728 * b) ** 3
  const s = (lightness - 0.0894841775 * a - 1.291485548 * b) ** 3
  return [
    4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
    -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
    -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
  ].map(gammaEncoded) as Channels
}

function gammaEncoded(linear: number) {
  const clamped = Math.min(1, Math.max(0, linear))
  const encoded = clamped <= 0.0031308 ? 12.92 * clamped : 1.055 * clamped ** (1 / 2.4) - 0.055
  return Math.round(encoded * 255)
}
