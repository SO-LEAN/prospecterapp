import { readFileSync } from 'node:fs'
import { beforeEach, describe, expect, it } from 'vitest'
import type { Model } from './model.ts'
import { cardOf, sentenceAbout, storyOf } from './story.ts'
import { removedWithoutItsIntention, withoutTheEvents } from './test/gaps.ts'
import { type Note, type Wall, wallOf } from './wall.ts'

/** Booking's model, as the generator last read it from the code. Vitest runs in the front's folder. */
const BOOKING = JSON.parse(readFileSync('public/docs/event-storming/booking/model.json', 'utf8')) as Model

/** Booking's model, as if forgetting an appointment removed it through the repository alone, without an event. */
const APPOINTMENT_REMOVED_WITHOUT_EVENT = removedWithoutItsIntention(
  withoutTheEvents(BOOKING, 'AppointmentForgotten'),
  'ForgetAppointmentOfErasedExchange',
  'forget',
)

/** Reporting's policy, which picks the command it sends by the type of the event it hears. */
const RECORD_FACTS = 'Prospecter\\Core\\Reporting\\Application\\Policy\\RecordFactsPolicy'

/** Built again in each test, so that the mutation knows which tests run each line of the generator. */
let wall: Wall

beforeEach(() => {
  wall = wallOf(BOOKING)
})

function noteOf(slug: string, kind: Note['kind']): Note {
  const note = wall.notes.find(
    (candidate) => candidate.slug === slug && candidate.kind === kind && !candidate.badge,
  )
  if (note === undefined) throw new Error(`No post-it ${slug} on the wall`)
  return note
}

describe('the story of a post-it', () => {
  it('lights from who asks to the other context that hears what happened', () => {
    const story = [...storyOf(wall, noteOf('command:BookSlot', 'command'))].map((note) => note.label)

    expect(story).toEqual(
      expect.arrayContaining([
        'Anyone with the link',
        'Book slot',
        'Booking page',
        'Slot booked',
        'Identify booker',
      ]),
    )
  })

  it('names on the card of a reaction moved into the lane of its event its own module, and the lane it stands in', () => {
    const prospecting = wallOf(
      JSON.parse(readFileSync('public/docs/event-storming/prospecting/model.json', 'utf8')) as Model,
    )
    const erasure = prospecting.notes.find(
      (note) => note.kind === 'policy' && note.label === 'Erase exchange of contact left unattached',
    )

    expect(erasure === undefined ? '' : cardOf(prospecting, erasure)).toContain(
      '<dt>Where</dt><dd>Prospecting › Exchange, in the lane of Contact, whose event it hears</dd>',
    )
  })

  it('lights the view that offers a command, and the actor who reads it', () => {
    const story = [...storyOf(wall, noteOf('command:OpenBooking', 'command'))].map((note) => note.label)

    expect(story).toEqual(expect.arrayContaining(['Member', 'My booking page', 'Booking opened']))
  })

  it('leaves out the other commands a view offers', () => {
    const story = [...storyOf(wall, noteOf('command:OpenBooking', 'command'))].map((note) => note.label)

    expect(story).not.toContain('Close booking')
  })

  it("gives a post-it's card its class, its module, its feature in French, and what comes before and after", () => {
    const card = cardIn(cardOf(wall, noteOf('command:BookSlot', 'command')))

    expect({
      class: card.querySelector('code')?.textContent,
      where: termOf(card, 'Where'),
      feature: card.querySelector('[lang="fr"]')?.textContent,
      before: termOf(card, 'Before'),
      after: termOf(card, 'Then'),
      copy: card.querySelector('[data-copy]')?.textContent,
    }).toEqual({
      class: 'Prospecter\\Core\\Booking\\Application\\PublicLink\\BookSlot\\BookSlot',
      where: 'Booking › Public link',
      feature: '« Réserver un créneau »',
      before: 'Anyone with the link',
      after: 'Account holidaysConnected calendarsHost agendasBooking pageOffered where?',
      copy: 'Copy the link to this post-it',
    })
  })

  it("lists in a post-it's card every feature that names its use case", () => {
    wall = wallOf(
      withFeatures(BOOKING, 'command:BookSlot', ['Réserver un créneau', 'Inviter qui me réserve']),
    )
    const card = cardIn(cardOf(wall, noteOf('command:BookSlot', 'command')))

    expect([...card.querySelectorAll('[lang="fr"]')].map((feature) => feature.textContent)).toEqual([
      '« Réserver un créneau »',
      '« Inviter qui me réserve »',
    ])
  })

  it("names in an actor's card the ports that identify it, who answers them and the use cases that ask them", () => {
    const card = cardIn(cardOf(wall, noteOf('actor:ROLE_USER', 'actor')))

    expect(termOf(card, 'Identified by')).toBe(
      'Hosts, answered by Accounts: Add inactive period, Change booking link, Choose slot duration, Close booking, Offer channels, Open booking, Set weekly windows',
    )
  })

  it("names in an actor's card each port that identifies it with only the use cases that ask that port", () => {
    const calendars = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) => ({
        ...sticky,
        identifiesTheActor: sticky.identifiesTheActor || sticky.slug === 'externalSystem:ConnectedCalendars',
      })),
    })
    const member = calendars.notes.find((note) => note.slug === 'actor:ROLE_USER' && !note.badge)
    const card = cardIn(member === undefined ? '' : cardOf(calendars, member))

    expect(termOf(card, 'Identified by')?.split('Hosts, ')[0]).toBe(
      'Connected calendars, answered by Connectors: My booking page, Open booking',
    )
  })

  it('names in a card the view that offers a command, its link and its condition', () => {
    const card = cardIn(cardOf(wall, noteOf('command:OpenBooking', 'command')))

    expect(termOf(card, 'Offered by')).toBe('My booking page link open, only while the page is closed')
  })

  it('names in the card of a command the rights its aggregates check', () => {
    const accounts = wallOf(
      JSON.parse(readFileSync('public/docs/event-storming/accounts/model.json', 'utf8')) as Model,
    )
    const register = accounts.notes.find(
      (note) => note.slug === 'command:RegisterAMember' && note.kind === 'command' && !note.badge,
    )
    const card = cardIn(register === undefined ? '' : cardOf(accounts, register))

    expect(termOf(card, 'Access refusals')).toBe('Administrators only')
  })

  it('names each right apart in the card of a command whose aggregates check several', () => {
    const personalData = wallOf(
      JSON.parse(readFileSync('public/docs/event-storming/personal-data/model.json', 'utf8')) as Model,
    )
    const complete = personalData.notes.find(
      (note) => note.slug === 'command:CompleteContact' && note.kind === 'command' && !note.badge,
    )
    const card = cardIn(complete === undefined ? '' : cardOf(personalData, complete))

    expect(termOf(card, 'Access refusals')).toBe(
      'Personal data managers only, The person or a personal data manager only',
    )
  })

  it('names no right in the card of a command whose aggregates check none', () => {
    const card = cardIn(cardOf(wall, noteOf('command:BookSlot', 'command')))

    expect(termOf(card, 'Access refusals')).toBeUndefined()
  })

  it('notes once in a card the dashed links between the same post-its that read the same', () => {
    const connectors = wallOf(modelIn('connectors'))
    const push = connectors.notes.find((note) => note.kind === 'command' && note.label === 'Push exchange')
    const card = cardIn(push === undefined ? '' : cardOf(connectors, push))
    const notes = [...card.querySelectorAll('p.note')].map((note) => note.textContent)

    expect(
      notes.filter(
        (note) => note === 'Dashed, from “Push exchange” to “Calendar entry”: only in some states.',
      ),
    ).toHaveLength(1)
  })

  it('keeps in a card one note per condition of the dashed links between the same post-its', () => {
    const connectors = wallOf(modelIn('connectors'))
    const push = connectors.notes.find((note) => note.kind === 'command' && note.label === 'Push exchange')
    const toTheEntry = connectors.edges.filter(
      (edge) => edge.from === push && edge.to.label === 'Calendar entry' && !edge.certain,
    )
    const conditions = [null, 'when the exchange is pushed', 'when the push is refused']
    const edges = connectors.edges.map((edge) => {
      const index = toTheEntry.indexOf(edge)
      return index === -1 ? edge : { ...edge, when: conditions[index % conditions.length] ?? null }
    })
    const card = cardIn(push === undefined ? '' : cardOf({ ...connectors, edges }, push))
    const notes = [...card.querySelectorAll('p.note')].map((note) => note.textContent)

    expect(
      notes.filter((note) => note?.startsWith('Dashed, from “Push exchange” to “Calendar entry”')),
    ).toEqual([
      'Dashed, from “Push exchange” to “Calendar entry”: only in some states.',
      'Dashed, from “Push exchange” to “Calendar entry”: only when the exchange is pushed.',
      'Dashed, from “Push exchange” to “Calendar entry”: only when the push is refused.',
    ])
  })

  it('tells a step in one sentence', () => {
    const step = noteOf('command:BookSlot', 'command').step

    expect(cardIn(sentenceAbout(wall, step)).textContent).toBe(
      'Anyone with the link asks to Book slot, which asks Account holidays, Connected calendars, Host agendas. Booking page records Slot booked. Personal data hears it: Identify booker. ?! Offered where?',
    )
  })

  it('says that a command removes an aggregate without an event', () => {
    wall = wallOf(APPOINTMENT_REMOVED_WITHOUT_EVENT)
    const step = noteOf('command:ForgetAppointmentOfErasedExchange', 'command').step

    expect(cardIn(sentenceAbout(wall, step)).textContent).toContain(
      'Appointment is removed, and records no event.',
    )
  })

  it('says that a command changes and removes an aggregate without an event', () => {
    const forget =
      'command:Prospecter\\Core\\Booking\\Application\\Appointment\\ForgetAppointmentOfErasedExchange\\ForgetAppointmentOfErasedExchange'
    const restored = wallOf({
      ...APPOINTMENT_REMOVED_WITHOUT_EVENT,
      links: [
        ...APPOINTMENT_REMOVED_WITHOUT_EVENT.links,
        {
          from: forget,
          to: 'aggregate:Prospecter\\Core\\Booking\\Domain\\Model\\Appointment',
          via: 'restore',
          certain: true,
          when: null,
          arm: null,
          heard: [],
        },
      ],
    })
    const command = restored.notes.find((note) => note.slug === 'command:ForgetAppointmentOfErasedExchange')
    if (command === undefined) throw new Error('No post-it Forget appointment of erased exchange on the wall')

    expect(cardIn(sentenceAbout(restored, command.step)).textContent).toContain(
      'Appointment changes through restore() and is removed, and records no event.',
    )
  })

  it('names once an aggregate that its command changes through several methods without an event', () => {
    const told = pushExchangeTold()

    expect(told).toContain(
      'Calendar entry changes through awaits(), forget(), of(), pushed() and refused(), and records no event.',
    )
    expect(told.split('Calendar entry').length - 1).toBe(1)
  })

  it('names once an aggregate that its command changes through several methods, and each event it may record once', () => {
    expect(pushExchangeTold()).toContain(
      'Connection may record Connection lost, Video call link created and Calendar recreated.',
    )
  })

  it('joins by "or" the events that the arms of one choice record', () => {
    expect(toldOf('campaigns', 'Put tags')).toContain(
      'Tagging records Contact tagging started or Organization tagging started and Contact tags changed or Organization tags changed.',
    )
  })

  it('says "may record" for the event of a choice whose other arms record none', () => {
    const campaigns = modelIn('campaigns')
    const links = campaigns.links.filter((link) => !link.to.endsWith('OrganizationTagsChanged'))

    expect(toldIn({ ...campaigns, links }, 'Put tags')).toContain(
      'Tagging records Contact tagging started or Organization tagging started, and may record Contact tags changed.',
    )
  })

  it('joins by "and" the events that one arm of a choice records', () => {
    const campaigns = modelIn('campaigns')
    const contact = campaigns.links.find(
      (link) => link.via === 'tagWith' && link.to.endsWith('ContactTagsChanged'),
    )
    const started = campaigns.stickies.find((sticky) => sticky.name === 'CampaignStarted')
    if (contact === undefined || started === undefined)
      throw new Error('No tags changed on the wall of Campaigns')
    const links = [...campaigns.links, { ...contact, to: started.id }]

    expect(toldIn({ ...campaigns, links }, 'Put tags')).toContain(
      'Tagging records Contact tagging started or Organization tagging started and Contact tags changed and Campaign started or Organization tags changed.',
    )
  })

  it('tells apart the events an aggregate always records from those it may record', () => {
    expect(toldOf('personal-data', 'Forget contact')).toContain(
      'Person records Contact forgotten, and may record Duplicate suspicion lifted and Person picture removed.',
    )
  })

  it('names only the event that leads to a command that a policy sends among others', () => {
    expect(toldOf('reporting', 'Record contact facts')).toBe(
      'Whenever Contact facts changed (Personal data), Record facts sends Record contact facts.',
    )
  })

  it('names only the event that leads to a command that a policy may send among others', () => {
    expect(toldOf('campaigns', 'Record contact facts')).toBe(
      'Whenever Contact facts changed (Personal data), Record facts may send (only in some states) Record contact facts.',
    )
  })

  it('names for each command of a policy the event that leads to it', () => {
    expect(toldOf('reporting', 'Record organization facts')).toBe(
      'Whenever Organization facts changed (Prospecting), Record facts sends Record organization facts.',
    )
  })

  it('tells the condition the code writes for a command a policy may send', () => {
    const reporting = modelIn('reporting')
    const links = reporting.links.map((link) =>
      link.from === `policy:${RECORD_FACTS}` && link.to.endsWith('RecordOrganizationFacts')
        ? { ...link, certain: false, when: 'while it is located' }
        : link,
    )

    expect(toldIn({ ...reporting, links }, 'Record organization facts')).toBe(
      'Whenever Organization facts changed (Prospecting), Record facts may send (only while it is located) Record organization facts.',
    )
  })

  it('names every event a policy hears when each of them leads to the command it sends among others', () => {
    const reporting = modelIn('reporting')
    const heard = reporting.links
      .filter((link) => link.to === `policy:${RECORD_FACTS}`)
      .map((link) => link.from)
    const links = reporting.links.map((link) =>
      link.from === `policy:${RECORD_FACTS}` ? { ...link, heard } : link,
    )

    expect(toldIn({ ...reporting, links }, 'Record contact facts')).toBe(
      'Whenever Contact facts changed (Personal data) or Exchange facts changed (Prospecting) or Organization facts changed (Prospecting) or Opportunity facts changed (Sales), Record facts sends Record contact facts.',
    )
  })

  it('tells once the reaction of a policy that stands in the step of its command', () => {
    expect(pushExchangeTold()).toMatch(
      /^Whenever Exchange facts changed \(Prospecting\), Push exchange sends Push exchange\. Then Push exchange, which asks /,
    )
  })

  it('names each hotspot of a step once', () => {
    expect(pushExchangeTold().split('?! No event recorded').length - 1).toBe(1)
  })
})

/**
 * The sentence of Connectors' Push exchange, whose command changes two aggregates through several methods each, as if
 * its calendar entry recorded no event.
 */
function pushExchangeTold(): string {
  const connectors = wallOf(
    withoutTheEvents(
      modelIn('connectors'),
      'CalendarEntryCreated',
      'ExchangePushed',
      'PushRefused',
      'PushPostponed',
      'CalendarEntryForgotten',
    ),
  )
  const push = connectors.notes.find((note) => note.kind === 'command' && note.label === 'Push exchange')
  if (push === undefined) throw new Error('No post-it Push exchange on the wall of Connectors')
  return cardIn(sentenceAbout(connectors, push.step)).textContent ?? ''
}

/** The model of the context in its folder, as the generator last read it from the code. */
function modelIn(folder: string): Model {
  return JSON.parse(readFileSync(`public/docs/event-storming/${folder}/model.json`, 'utf8')) as Model
}

/** The sentence of a command's step, on the wall of the context in its folder. */
function toldOf(folder: string, command: string): string {
  return toldIn(modelIn(folder), command)
}

function toldIn(model: Model, command: string): string {
  const other = wallOf(model)
  const note = other.notes.find((candidate) => candidate.kind === 'command' && candidate.label === command)
  if (note === undefined) throw new Error(`No post-it ${command} on the wall of ${model.context}`)
  return cardIn(sentenceAbout(other, note.step)).textContent ?? ''
}

/** The model, as if these features named the use case of the post-it of this slug. */
function withFeatures(model: Model, slug: string, features: string[]): Model {
  return {
    ...model,
    stickies: model.stickies.map((sticky) => (sticky.slug === slug ? { ...sticky, features } : sticky)),
  }
}

function cardIn(html: string): HTMLElement {
  const card = document.createElement('div')
  card.innerHTML = html
  return card
}

function termOf(card: HTMLElement, term: string): string | undefined {
  const terms = [...card.querySelectorAll('dt')]
  return terms.find((dt) => dt.textContent === term)?.nextElementSibling?.textContent ?? undefined
}
