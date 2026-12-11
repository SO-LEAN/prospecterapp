import { readFileSync } from 'node:fs'
import { beforeEach, describe, expect, it } from 'vitest'
import type { Model } from './model.ts'
import { pageOf } from './page.ts'

/** Booking's model, as the generator last read it from the code. Vitest runs in the front's folder. */
const BOOKING = JSON.parse(readFileSync('public/docs/event-storming/booking/model.json', 'utf8')) as Model
const ASSETS = { style: '.sticky { position: absolute; }', font: 'AAAA' }

/** Built again in each test, so that the mutation knows which tests run each line of the generator. */
let page: string
let document: Document

beforeEach(() => {
  page = pageOf(BOOKING, ASSETS)
  document = new DOMParser().parseFromString(page, 'text/html')
})

describe('the page of a wall', () => {
  it('writes one wall for the context, each module a lane named on a tape', () => {
    expect([...document.querySelectorAll('.lane-tape')].map((tape) => tape.textContent)).toEqual([
      'Appointment',
      'Booking page',
      'Public link',
    ])
  })

  it("names in the legend the member's AI's badge an extension of Brandolini's grammar", () => {
    expect(document.querySelector('#legend .extension')?.textContent).toBe(
      "Member's AI: a badge on each use case it calls, an extension of Brandolini's grammar",
    )
  })

  it("says nothing of the member's AI on a wall it calls nothing of", () => {
    const withoutTheAi = pageOf(
      { ...BOOKING, links: BOOKING.links.filter((link) => link.from !== 'actor:mcp') },
      ASSETS,
    )

    expect(
      new DOMParser().parseFromString(withoutTheAi, 'text/html').querySelector('#legend .extension'),
    ).toBeNull()
  })

  it('holds in its script every function of the marker that draws a routed arrow', () => {
    const script = [...document.querySelectorAll('script')].at(-1)?.textContent ?? ''
    const functions = functionsBeforeTheWallIn(script)
    const helpers = mutationHelpersIn(functions)
    const routed = new Function(
      ...helpers,
      `${functions}\nreturn arrowOf({ x: 0, y: 0, w: 132, h: 132, seed: 'a' }, { x: 400, y: 500, w: 132, h: 132, seed: 'b' }, true, { out: 150, corridor: 360, drop: 150 }).curve`,
    )

    expect(routed(...helpers.map(() => inertMutationHelper))).toMatch(/^M135,.* L391,[\d.]+$/)
  })

  it('leads back to the overview from the root of its breadcrumb', () => {
    const root = document.querySelector('#bar .crumb')

    expect([root?.tagName, root?.getAttribute('href'), root?.textContent]).toEqual([
      'A',
      '../',
      'Event storming',
    ])
  })

  it('draws each post-it square on its paper, leaning', () => {
    const sticky = stickyOf('Book slot')

    expect([
      sticky?.style.width,
      sticky?.style.height,
      sticky?.querySelector('.paper') !== null,
      sticky?.style.getPropertyValue('--r'),
    ]).toEqual(['132px', '132px', true, expect.stringMatching(/^-?\d+\.\d\ddeg$/)])
  })

  it('writes the labels in the embedded handwriting, and loads nothing from outside', () => {
    const style = document.querySelector('style')?.textContent ?? ''

    expect([
      style.includes('src: url(data:font/woff2;base64,AAAA)'),
      document.querySelectorAll('link, script[src], img[src^="http"]').length,
    ]).toEqual([true, 0])
  })

  it('stamps an event published to the other contexts', () => {
    expect(stickyOf('Slot booked', '.role-stamp')?.textContent).toBe('PUBLISHED')
  })

  it('links a pictogram to the post-it of another wall it jumps to', () => {
    const jump = stickyOf('Slot booked', 'a.jump')

    expect([jump?.getAttribute('href'), jump?.getAttribute('aria-label')]).toEqual([
      '../personal-data/#at=policy%3AIdentifyBookerPolicy',
      'Heard by “Identify booker” · Personal data',
    ])
  })

  it('marks a pictogram that leads nowhere as pointing away', () => {
    const unanswered = new DOMParser().parseFromString(
      pageOf(
        { ...BOOKING, stickies: BOOKING.stickies.map((sticky) => ({ ...sticky, answers: [] })) },
        ASSETS,
      ),
      'text/html',
    )

    expect(unanswered.querySelector('button.jump.away')?.getAttribute('aria-label')).toMatch(/^Answered by /)
  })

  it('lists in a « +n » the pictograms a post-it has no room for, each leading to its wall', () => {
    const more = membersOf()?.querySelector('.more')
    const listed = [...(more?.querySelectorAll('.more-jumps > *') ?? [])]

    expect([
      more?.querySelector('.jump.more')?.textContent,
      listed.map((item) => [item.tagName, item.className, item.getAttribute('href')?.startsWith('../')]),
      more?.querySelectorAll('.more-jumps > * > svg').length,
      more?.querySelector('.more-jumps')?.childNodes.length,
    ]).toEqual(['+5', Array(5).fill(['A', 'away', true]), 5, 5])
  })

  it('names in the « +n » each pictogram it lists, and its own items by what they lead to', () => {
    const more = membersOf()?.querySelector('.more')
    const tips = [...(more?.querySelectorAll('.more-jumps > *') ?? [])].map((item) => item.textContent)

    expect([
      more?.querySelector('.jump.more')?.getAttribute('aria-label'),
      [...(more?.querySelectorAll('.more-jumps > *') ?? [])].map((item) => item.getAttribute('data-jump')),
    ]).toEqual([`5 more: ${tips.join(', ')}`, ['3', '4', '5', '6', '7']])
  })

  it('draws a pictogram of this wall plain, with its arrow, and one away with its own', () => {
    document = accountsPage()
    const on = stickyOf('Account opened', 'button.jump')
    const away = stickyOf('List accounts', 'a.jump')

    expect([
      on?.className,
      on?.querySelector('path')?.getAttribute('d'),
      away?.querySelector('path')?.getAttribute('d'),
    ]).toEqual(['jump', 'M5 12h13M13 6l6 6-6 6', 'M8 16L18 6M10 6h8v8'])
  })

  it('draws a pictogram back with its arrow back', () => {
    const back = [...accountsPage().querySelectorAll('.sticky button.jump')].find((jump) =>
      jump.getAttribute('style')?.startsWith('left:'),
    )

    expect(back?.querySelector('path')?.getAttribute('d')).toBe('M19 12H6M11 6l-6 6 6 6')
  })

  it('writes nothing beside a post-it but its paper and its pictograms', () => {
    const stickies = [...document.querySelectorAll('.sticky'), membersOf()]
    const besides = stickies.flatMap((sticky) =>
      [...(sticky?.childNodes ?? [])].map((node) =>
        node instanceof Element ? (node.className.split(' ')[0] ?? '') : `text ${node.textContent}`,
      ),
    )

    expect([...new Set(besides)].sort()).toEqual(['jump', 'more', 'paper'])
  })

  it('tells the wall as text without its script', () => {
    expect(document.querySelector('#story')?.textContent).toContain('Anyone with the link asks to Book slot')
  })

  it('writes the same page from the same model', () => {
    expect(pageOf(BOOKING, ASSETS)).toBe(page)
  })
})

/** The page of Accounts. A policy on its own wall hears its published Account opened, and other walls read its List accounts. */
function accountsPage(): Document {
  const accounts = JSON.parse(readFileSync('public/docs/event-storming/accounts/model.json', 'utf8')) as Model
  return new DOMParser().parseFromString(pageOf(accounts, ASSETS), 'text/html')
}

/** Accounts' published service of the members, whose readers outnumber the room of its post-it. */
function membersOf(): Element | undefined {
  const page = accountsPage()
  return [...page.querySelectorAll('.sticky')].find(
    (sticky) =>
      sticky.querySelector('.role-label')?.textContent === 'Members' &&
      sticky.querySelector('.more') !== null,
  )
}

/** The post-it of a label, or what it holds of a selector. */
function stickyOf(label: string, inside?: string): HTMLElement | null | undefined {
  const sticky = [...document.querySelectorAll<HTMLElement>('.sticky')].find(
    (candidate) =>
      candidate.querySelector('.role-label')?.textContent === label &&
      (inside === undefined || candidate.querySelector(inside) !== null),
  )
  return inside === undefined ? sticky : sticky?.querySelector<HTMLElement>(inside)
}

/** The functions that the page's script writes before it runs the wall. */
function functionsBeforeTheWallIn(script: string): string {
  const call = script.indexOf('\n(function runTheWall(')
  if (call < 0) throw new Error("The page's script does not run the wall")
  return script.slice(0, call)
}

/**
 * The helpers that the mutation's instrumentation calls in the functions it mutates (`stryMutAct_…`, `stryCov_…`).
 * During a mutation, the page's script holds those calls, so the copy that a test runs needs them defined.
 */
function mutationHelpersIn(script: string): string[] {
  return [...new Set(script.match(/\bstry(?:MutAct|Cov)_\w+\b/g))]
}

/** In a test's copy of the page's script, no mutant is active and no coverage is recorded. */
function inertMutationHelper(): false {
  return false
}
