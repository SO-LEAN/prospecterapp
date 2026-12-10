import { readdirSync, readFileSync } from 'node:fs'
import { beforeEach, describe, expect, it } from 'vitest'
import { folderOf, type Link, type Model, type Sticky } from './model.ts'
import { overviewOf } from './overview.ts'
import { wallOf } from './wall.ts'

/** Every context's model, as the generator last read them from the code. Vitest runs in the front's folder. */
const WALLS = 'public/docs/event-storming'
const MODELS = readdirSync(WALLS, { withFileTypes: true })
  .filter((entry) => entry.isDirectory())
  .map((entry) => JSON.parse(readFileSync(`${WALLS}/${entry.name}/model.json`, 'utf8')) as Model)
const ASSETS = { style: '', font: 'AAAA' }

/** Built again in each test, so that the mutation knows which tests run each line of the generator. */
let page: string
let document: Document

beforeEach(() => {
  page = overviewOf(MODELS, ASSETS)
  document = new DOMParser().parseFromString(page, 'text/html')
})

function rowsOf(table: string): string[] {
  return [...document.querySelectorAll(`#${table} tbody tr`)].map((row) =>
    [...row.querySelectorAll('td')].map((cell) => cell.textContent?.trim()).join(' | '),
  )
}

/** A post-it of a made-up wall, its id its slug. */
function sticky(
  type: Sticky['type'],
  context: string,
  slug: string,
  answers: Sticky['answers'] = [],
): Sticky {
  return {
    id: slug,
    slug,
    type,
    label: slug.replace(/^.*:/, ''),
    feature: null,
    name: slug,
    class: null,
    context,
    module: null,
    detail: null,
    answeredBy: [],
    answers,
    readBy: [],
    rights: [],
    identifiesTheActor: false,
  }
}

function link(from: string, to: string): Link {
  return { from, to, via: null, certain: true, when: null, arm: null, heard: [] }
}

/** Alpha's wall, which holds each kind of post-it the overview must leave out beside those it lists. */
const ALPHA: Model = {
  context: 'Alpha',
  modules: [],
  stickies: [
    sticky('event', 'Alpha', 'published:Zeta'),
    sticky('event', 'Alpha', 'published:Eta'),
    sticky('policy', 'Beta', 'Beta/policy:Hear'),
    sticky('policy', 'Alpha', 'policy:Own'),
    sticky('event', 'Beta', 'Beta/published:Theirs'),
    sticky('event', 'Beta', 'Beta/published:Heard'),
    sticky('event', 'Gamma', 'Gamma/published:Heard'),
    sticky('command', 'Alpha', 'command:Send'),
    sticky('externalSystem', 'Alpha', 'externalSystem:Zebras', [
      { context: 'Beta', slug: 'readModel:Z', label: 'Z' },
    ]),
    sticky('externalSystem', 'Alpha', 'externalSystem:Ants', [
      { context: 'Beta', slug: 'readModel:A', label: 'A' },
      { context: null, slug: null, label: 'Nowhere' },
    ]),
    sticky('externalSystem', 'Beta', 'Beta/externalSystem:Theirs', [
      { context: 'Alpha', slug: 'readModel:T', label: 'T' },
    ]),
    sticky('readModel', 'Alpha', 'readModel:View', [{ context: 'Beta', slug: 'readModel:V', label: 'V' }]),
  ],
  links: [
    link('published:Zeta', 'Beta/policy:Hear'),
    link('published:Eta', 'Beta/policy:Hear'),
    link('published:Eta', 'policy:Own'),
    link('Beta/published:Theirs', 'Beta/policy:Hear'),
    link('Beta/published:Heard', 'policy:Own'),
    link('Gamma/published:Heard', 'policy:Own'),
    link('command:Send', 'Beta/policy:Hear'),
  ],
}

describe('the overview of a made-up wall', () => {
  const made = new DOMParser().parseFromString(overviewOf([ALPHA], ASSETS), 'text/html')
  const rows = (table: string): string[] =>
    [...made.querySelectorAll(`#${table} tbody tr`)].map((row) =>
      [...row.querySelectorAll('td')].map((cell) => cell.textContent?.trim()).join(' | '),
    )

  it('lists only the events of the wall that a policy of another context hears, by their label', () => {
    expect(rows('events')).toEqual(['Alpha | Eta | Beta | Hear', 'Alpha | Zeta | Beta | Hear'])
  })

  it('lists only the ports of the wall that a service of another context answers, by their label', () => {
    expect(rows('services')).toEqual(['Alpha | Ants | Beta | A', 'Alpha | Zebras | Beta | Z'])
  })

  it("counts the wall's post-its and the events its policies hear, in the singular when there is one", () => {
    expect(made.querySelector('#contexts .counts')?.textContent).toBe(
      '1 lane · 1 command · 1 read model · 2 events · 2 events heard · 1 policy',
    )
  })
})

describe('the overview of the contexts', () => {
  it('leads from each context to its wall', () => {
    expect(
      [...document.querySelectorAll<HTMLAnchorElement>('#contexts a.wall')].map((link) => [
        link.textContent?.trim(),
        link.getAttribute('href'),
      ]),
    ).toEqual([
      ['Accounts', 'accounts/'],
      ['Booking', 'booking/'],
      ['Campaigns', 'campaigns/'],
      ['Connectors', 'connectors/'],
      ['Personal data', 'personal-data/'],
      ['Prospecting', 'prospecting/'],
      ['Reporting', 'reporting/'],
      ['Sales', 'sales/'],
    ])
  })

  it('leaves out a count of none', () => {
    const reporting = [...document.querySelectorAll('#contexts li')].find(
      (context) => context.querySelector('a.wall')?.textContent === 'Reporting',
    )

    expect(reporting?.querySelector('.counts')?.textContent).toBe(
      '1 lane · 4 commands · 1 read model · 3 events heard · 1 policy',
    )
  })

  it('lists the events a context publishes that the policies of another one hear', () => {
    expect(rowsOf('events')).toContain('Booking | Slot booked | Personal data | Identify booker')
  })

  it('lists the published services the ports of a context ask of another one', () => {
    expect(rowsOf('services')).toContain('Booking | Hosts | Accounts | Members')
  })

  it('still lists a port that only identifies the actor among those that ask another context', () => {
    expect(rowsOf('services')).toContain('Prospecting | Prospectors | Accounts | Members')
  })

  it('links each port that asks another context to a post-it of its wall, the actor for a port that identifies it', () => {
    const lost = [...document.querySelectorAll<HTMLAnchorElement>('#services tbody tr td:nth-child(2) a')]
      .map((link) => link.getAttribute('href') ?? '')
      .filter((href) => {
        const [folder, at] = href.split('/#at=')
        const model = MODELS.find((candidate) => `${folderOf(candidate.context)}` === folder)
        const slug = decodeURIComponent(at ?? '')
        return model === undefined || !wallOf(model).notes.some((note) => !note.badge && note.slug === slug)
      })

    expect(lost).toEqual([])
  })

  it('links each event to its post-it on the wall that publishes it', () => {
    const link = [...document.querySelectorAll<HTMLAnchorElement>('#events a')].find(
      (candidate) => candidate.textContent === 'Slot booked',
    )

    expect(link?.getAttribute('href')).toBe('booking/#at=published%3ASlotBooked')
  })

  it('draws each context', () => {
    expect(document.querySelectorAll('#map .context').length).toBe(8)
  })

  it('draws an arrow from a context to another one whose policies hear its events', () => {
    expect(document.querySelector('#map .relation.events title')?.textContent).toMatch(
      /^\w[\w ]* publishes to \w[\w ]*: \d+$/,
    )
  })

  it('draws an arrow from a context to another one whose published services it asks', () => {
    expect(document.querySelector('#map .relation.services title')?.textContent).toMatch(
      /^\w[\w ]* asks \w[\w ]*: \d+$/,
    )
  })

  it('loads nothing from outside', () => {
    expect(document.querySelectorAll('link, script[src], img[src^="http"]').length).toBe(0)
  })

  it('writes the page the repository holds, which make event-storming wrote', () => {
    const font = readFileSync('event-storming/font/patrick-hand.woff2').toString('base64')

    expect(overviewOf(MODELS, { style: '', font })).toBe(readFileSync(`${WALLS}/index.html`, 'utf8'))
  })

  it('writes the same page from the same models, whatever their order', () => {
    expect(overviewOf([...MODELS].reverse(), ASSETS)).toBe(page)
  })
})
