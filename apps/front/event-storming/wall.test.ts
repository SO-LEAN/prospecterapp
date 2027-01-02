import { readFileSync } from 'node:fs'
import { beforeEach, describe, expect, it } from 'vitest'
import { folderOf, type Model } from './model.ts'
import { removedWithoutItsIntention, withoutTheEvents } from './test/gaps.ts'
import { type Note, SIZE, type Wall, wallOf } from './wall.ts'

/** Booking's model, as the generator last read it from the code. Vitest runs in the front's folder. */
const BOOKING = JSON.parse(readFileSync('public/docs/event-storming/booking/model.json', 'utf8')) as Model

/** Built again in each test, so that the mutation knows which tests run each line of the generator. */
let wall: Wall

beforeEach(() => {
  wall = wallOf(BOOKING)
})

/** A model of the code as the generator last read it, by the folder of its context. */
function modelOf(folder: string): Model {
  return JSON.parse(readFileSync(`public/docs/event-storming/${folder}/model.json`, 'utf8')) as Model
}

function noteOf(slug: string, kind?: Note['kind']): Note {
  const note = wall.notes.find(
    (candidate) => candidate.slug === slug && (kind === undefined || candidate.kind === kind),
  )
  if (note === undefined) throw new Error(`No post-it ${slug} on the wall`)
  return note
}

describe('the wall of a context', () => {
  it("gives each module a lane, in the modules' order when no lane hears another one", () => {
    expect(wall.lanes.map((lane) => lane.label)).toEqual(['Appointment', 'Booking page', 'Public link'])
  })

  it('puts a lane that hears another one under it', () => {
    const lanes = wallOf(modelOf('connectors')).lanes.map((lane) => lane.name)

    expect([lanes.includes('Connection'), lanes.indexOf('Connection') < lanes.indexOf('Calendar')]).toEqual([
      true,
      true,
    ])
  })

  it('puts first, of lanes that hear each other, the one whose reactions to the others most outnumber those it hears', () => {
    const lanes = wallOf(modelOf('prospecting')).lanes.map((lane) => lane.name)

    expect([
      lanes.indexOf('Contact') < lanes.indexOf('Exchange'),
      lanes.indexOf('Exchange') < lanes.indexOf('Attachment'),
    ]).toEqual([true, true])
  })

  it('moves a reaction into the lane of the event it hears when that lane stands lower, naming its own module', () => {
    const erasure = wallOf(modelOf('prospecting')).notes.find(
      (note) => note.kind === 'policy' && note.label === 'Push back erasure of contact to attach',
    )

    expect([erasure?.step.lane, erasure?.step.module]).toEqual(['Exchange', 'Contact'])
  })

  it('leads a policy from the event it hears in another step, even when its own command records that event', () => {
    const prospecting = wallOf(modelOf('prospecting'))
    const inReturn = prospecting.notes.find(
      (note) => note.kind === 'policy' && note.label === 'Suspect duplicate in return',
    )
    const heard = prospecting.edges
      .filter((edge) => edge.drawn && edge.to === inReturn)
      .map((edge) => edge.from)

    expect([
      heard.map((event) => event.label),
      heard.every((event) => event.step !== inReturn?.step),
    ]).toEqual([['Duplicate suspected'], true])
  })

  it('gives a context without modules one lane, named after it', () => {
    expect(wallOf(modelOf('reporting')).lanes.map((lane) => lane.label)).toEqual(['Reporting'])
  })

  it('puts a root policy in the lane of the command it sends', () => {
    expect(noteOf('policy:ForgetAppointmentOfErasedExchangePolicy').step.lane).toBe('Appointment')
  })

  it('makes a step of the command, its aggregate and its event, which touch', () => {
    const open = noteOf('command:OpenBooking')
    const [aggregate, event] = (['aggregate', 'event'] as const).map((kind) =>
      open.step.notes.find((note) => note.kind === kind),
    )

    expect([
      aggregate?.label,
      aggregate?.via,
      event?.label,
      overlaps(open, aggregate),
      overlaps(aggregate, event),
    ]).toEqual(['Booking page', 'open', 'Booking opened', true, true])
  })

  it('tucks what a command asks under it, one under the other, but the ports that only identify the actor', () => {
    const book = noteOf('command:BookSlot')
    const ports = book.step.notes.filter((note) => note.port)
    const stacked = ports
      .slice(1)
      .every((port, index) => port.y <= (ports[index]?.y ?? 0) + (ports[index]?.h ?? 0) + 2)

    expect([ports.map((port) => port.label), overlaps(book, ports[0]), stacked]).toEqual([
      ['Account holidays', 'Connected calendars', 'Host agendas'],
      true,
      true,
    ])
  })

  it("names the port that identifies the actor on the actor's post-it, leading to the service that answers it", () => {
    const member = noteOf('command:BookSlot').step.notes.find((note) => note.kind === 'actor')

    expect(member?.jumps.map((jump) => [jump.href, jump.tip])).toEqual([
      ['../accounts/#at=readModel%3AViewMembers', 'Identified by “Hosts”, answered by “Members” · Accounts'],
    ])
  })

  it("names the contexts that answer an identifying port on the actor's post-it when no published service answers it", () => {
    const unanswered = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) => ({ ...sticky, answers: [] })),
    })
    const book = unanswered.notes.find((note) => note.slug === 'command:BookSlot')
    const member = book?.step.notes.find((note) => note.kind === 'actor')

    expect(member?.jumps.map((jump) => [jump.href, jump.tip])).toEqual([
      [null, 'Identified by “Hosts”, answered by Accounts'],
    ])
  })

  it('leads each reader of a published service to a post-it of the wall it names', () => {
    const folders = [
      'accounts',
      'booking',
      'campaigns',
      'connectors',
      'personal-data',
      'prospecting',
      'reporting',
    ]
    const lost = folders.flatMap((folder) =>
      modelOf(folder).stickies.flatMap((sticky) =>
        sticky.readBy
          .filter((reader) => reader.context !== null)
          .filter(
            (reader) =>
              !wallOf(modelOf(folderOf(reader.context ?? ''))).notes.some(
                (note) => !note.badge && note.slug === reader.slug,
              ),
          )
          .map((reader) => `${folder} → ${reader.context}/${reader.slug}`),
      ),
    )

    expect(lost).toEqual([])
  })

  it('draws an arrow only for a reaction', () => {
    expect(
      wall.edges.filter((edge) => edge.drawn).map((edge) => `${edge.from.label} → ${edge.to.label}`),
    ).toEqual([
      'Exchange facts changed → Forget appointment of erased exchange',
      'Forget appointment of erased exchange → Forget appointment of erased exchange',
      'Member removed → Close the removed hosts booking',
      'Close the removed hosts booking → Close the removed hosts booking',
      'Slot booked → Identify booker',
    ])
  })

  it('stacks the events of other contexts a policy hears one under the other, left of it, each with its arrow', () => {
    const reporting = wallOf(modelOf('reporting'))
    const policy = reporting.notes.find((note) => note.kind === 'policy' && note.label === 'Record facts')
    const heard = policy?.step.notes.filter((note) => note.kind === 'event' && note.foreign) ?? []
    const strips = policy?.step.strips.filter((strip) => heard.includes(strip.note)) ?? []
    const arrows = reporting.edges.filter((edge) => edge.drawn && edge.to === policy).map((edge) => edge.from)

    expect([
      heard.map((event) => event.label),
      heard.every((event) => event.x === heard[0]?.x),
      strips.every((strip, index) => {
        const next = strips[index + 1]
        return next === undefined || strip.y + strip.h <= next.y
      }),
      heard.every((event) => event.x + event.w + SIZE.arrow <= (policy?.x ?? 0)),
      arrows,
    ]).toEqual([
      [
        'Contact facts changed',
        'Exchange facts changed',
        'Organization facts changed',
        'Opportunity facts changed',
      ],
      true,
      true,
      true,
      heard,
    ])
  })

  it('reads a policy whenever the events it hears happen', () => {
    expect(noteOf('policy:ForgetAppointmentOfErasedExchangePolicy').whenever).toBe('Exchange facts changed')
  })

  it('names up to four events a policy hears, and counts the others beyond the first', () => {
    const policies = wallOf(modelOf('prospecting')).notes.filter((note) => note.kind === 'policy')
    const wheneverOf = (label: string) => policies.find((note) => note.label === label)?.whenever

    expect([wheneverOf('Push back erasure of contact to attach'), wheneverOf('Track follow up')]).toEqual([
      'Exchange corrected or Exchange moved or Exchange noted or Exchange planned',
      'Exchange cancelled or 18 other events',
    ])
  })

  it('stands an actor post-it just left of each command it sends, one per command', () => {
    const commands = wall.notes.filter((note) => note.kind === 'command' && !note.foreign)
    const sent = commands.filter((command) =>
      BOOKING.links.some(
        (link) =>
          link.to === command.sticky?.id && link.from.startsWith('actor:') && link.from !== 'actor:mcp',
      ),
    )

    expect(
      sent.filter((command) => actorsBefore(command).length === 0).map((command) => command.label),
    ).toEqual([])
    expect(actorsBefore(noteOf('command:OpenBooking')).map((actor) => actor.label)).toEqual(['Member'])
  })

  it('stands an actor post-it just left of each view it reads', () => {
    expect(actorsBefore(noteOf('readModel:ViewMyBookingPage')).map((actor) => actor.label)).toEqual([
      'Member',
    ])
  })

  it('stands no actor alone: each one stands before the command or the view it touches', () => {
    const actors = wall.notes.filter((note) => note.kind === 'actor' && !note.badge)

    expect(actors.filter((actor) => !actorsBefore(actor.step.main as Note).includes(actor))).toEqual([])
  })

  it('stacks the platform operator above the daily schedule before Renew mail watch', () => {
    const renew = wallOf(modelOf('connectors')).notes.find(
      (note) => note.slug === 'command:RenewMailWatch' && note.kind === 'command',
    )

    expect(actorsBefore(renew).map((actor) => actor.label)).toEqual(['Platform operator', 'Daily schedule'])
  })

  it('stacks two people before a command they both send, in the order of the model', () => {
    const rename = wallOf(modelOf('personal-data')).notes.find(
      (note) => note.slug === 'command:RenamePerson' && note.kind === 'command',
    )

    expect(actorsBefore(rename).map((actor) => actor.label)).toEqual(['Prospector', 'Member'])
  })

  it('stacks a person above the platform operator and the daily schedule, whatever the order of the model', () => {
    const open = 'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\OpenBooking\\OpenBooking'
    const member = BOOKING.stickies.find(
      (sticky) => sticky.id === 'actor:ROLE_USER',
    ) as Model['stickies'][number]
    const screenless = [
      ['schedule', 'Daily schedule'],
      ['operator', 'Platform operator'],
    ].map(([name, label]) => ({
      ...member,
      id: `actor:${name}`,
      slug: `actor:${name}`,
      name: name ?? '',
      label: label ?? '',
    }))
    const sentByThree = wallOf({
      ...BOOKING,
      stickies: [...screenless, ...BOOKING.stickies],
      links: [
        ...BOOKING.links,
        ...screenless.map((actor) => ({
          from: actor.id,
          to: open,
          via: null,
          certain: true,
          when: null,
          arm: null,
          heard: [],
        })),
      ],
    })
    const command = sentByThree.notes.find(
      (note) => note.slug === 'command:OpenBooking' && note.kind === 'command',
    )

    expect(actorsBefore(command).map((actor) => actor.label)).toEqual([
      'Member',
      'Platform operator',
      'Daily schedule',
    ])
  })

  it('stands the platform operator before Erase campaign', () => {
    const erase = wallOf(modelOf('campaigns')).notes.find(
      (note) => note.slug === 'command:EraseCampaign' && note.kind === 'command',
    )

    expect(actorsBefore(erase).map((actor) => actor.label)).toEqual(['Platform operator'])
  })

  it('hangs from a view the commands its links offer, dashed when only in some states', () => {
    const offers = wall.brackets.find((bracket) => bracket.from === noteOf('readModel:ViewMyBookingPage'))

    expect(
      offers?.items.filter((item) => !item.certain).map((item) => [item.command.label, item.tip]),
    ).toEqual([
      ['Change booking link', 'Offered only once the page has a link'],
      ['Close booking', 'Offered only while the page is open'],
      ['Open booking', 'Offered only while the page is closed'],
    ])
  })

  it('ends each line of a view at the actor of the command it offers: view, actor, command', () => {
    const offers = wall.brackets.find((bracket) => bracket.from === noteOf('readModel:ViewMyBookingPage'))

    expect(
      offers?.items
        .filter((item) => item.to !== actorsBefore(item.command)[0])
        .map((item) => item.command.label),
    ).toEqual([])
  })

  it('offers a command of another lane by a pictogram on each side', () => {
    const campaigns = wallOf(modelOf('campaigns'))
    const add = campaigns.notes.find(
      (note) => note.slug === 'command:AddRecipient' && note.kind === 'command',
    )
    const sheet = campaigns.notes.find(
      (note) => note.slug === 'readModel:ViewCampaign' && note.kind === 'readModel',
    )
    const list = campaigns.notes.find(
      (note) => note.slug === 'readModel:ListCampaigns' && note.kind === 'readModel',
    )

    expect([
      add?.jumps.filter((jump) => jump.to === sheet).map((jump) => [jump.tip, jump.back]),
      sheet?.jumps.filter((jump) => jump.to === add).map((jump) => [jump.tip, jump.back]),
      add?.step.offers.map((offer) => offer.view),
      add?.step.gap,
    ]).toEqual([
      [['Offered by “Campaign detail” · Campaign', true]],
      [['Offers “Add recipient” · Recipient', false]],
      [list, sheet],
      null,
    ])
  })

  it('never asks where a command Google sends is offered, though Google reads a view on the wall', () => {
    const connectors = wallOf(modelOf('connectors'))
    const notification = connectors.notes.find(
      (note) => note.slug === 'command:NoteMailboxNotification' && note.kind === 'command',
    )

    expect([actorsBefore(notification).map((actor) => actor.label), notification?.step.gap]).toEqual([
      ['Google'],
      null,
    ])
  })

  it('asks where a command is offered when no view of the wall offers it, though its actor reads none in its lane', () => {
    const windows =
      'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\SetWeeklyWindows\\SetWeeklyWindows'
    const unoffered = wallOf({
      ...BOOKING,
      links: [
        ...BOOKING.links.filter((link) => link.to !== windows),
        { from: 'actor:public', to: windows, via: null, certain: true, when: null, arm: null, heard: [] },
      ],
    })
    const command = unoffered.notes.find((note) => note.slug === 'command:SetWeeklyWindows')
    const [actor] = actorsBefore(command)
    const lane = command?.step.lane

    expect([
      unoffered.notes.some(
        (note) =>
          note.kind === 'readModel' && note.step.lane === lane && note.step.senders.includes(actor as Note),
      ),
      command?.step.gap?.label,
      command?.step.gap?.why,
      (command?.step.gap?.x ?? 0) + (command?.step.gap?.w ?? 0) <= (actor?.x ?? 0),
    ]).toEqual([
      false,
      'Offered where?',
      'Anyone with the link reads views on this wall, and none carries a link to this command. The front must know its address by itself. Either a link is missing in the API, or the command is reached another way.',
      true,
    ])
  })

  it("puts a badge of the member's AI on each command it can call", () => {
    const badged = wall.notes.filter((note) => note.badge).map((note) => note.step.main?.label)

    expect(badged).toContain('Open booking')
  })

  it('asks where a command is offered when no view of its actor offers it', () => {
    expect(noteOf('command:BookSlot').step.gap?.label).toBe('Offered where?')
  })

  it('says when a command records no event, and when no view of its actor offers it', () => {
    wall = wallOf(withoutTheEvents(BOOKING, 'AppointmentForgotten', 'BookingPageSetUp'))
    const hotspots = wall.notes
      .filter((note) => note.kind === 'hotspot')
      .map((note) => `${note.step.main?.label}: ${note.label}`)

    expect(hotspots).toEqual([
      'Forget appointment of erased exchange: No event recorded',
      'Add inactive period: No event recorded',
      'Change booking link: No event recorded',
      'Choose slot duration: No event recorded',
      'Close booking: No event recorded',
      'Offer channels: No event recorded',
      'Open booking: No event recorded',
      'Set weekly windows: No event recorded',
      'Book slot: Offered where?',
    ])
  })

  it('shows the aggregate a command changes without an event, then says no event is recorded', () => {
    const campaigns = wallOf(
      withoutTheEvents(
        modelOf('campaigns'),
        'RecipientReopened',
        'CampaignResumed',
        'RecipientExchangeForgotten',
      ),
    )
    const reopen = campaigns.notes.find(
      (note) => note.slug === 'command:ReopenRecipientOfErasedExchange' && note.kind === 'command',
    )
    const changed = reopen?.step.notes.filter((note) => note.kind === 'aggregate') ?? []
    const gaps = reopen?.step.notes.filter((note) => note.kind === 'hotspot') ?? []
    const facing = changed.map((aggregate) =>
      gaps.find(
        (gap) => gap.y < aggregate.y + aggregate.h && aggregate.y < gap.y + gap.h && gap.x > aggregate.x,
      ),
    )

    expect([
      changed.map((aggregate) => `${aggregate.label} · ${aggregate.via}()`),
      facing.map((gap) => gap?.label),
      gaps[0]?.why,
      changed.every((aggregate, index) => !overlaps(aggregate, changed[index + 1])),
    ]).toEqual([
      ['Campaign · forgetExchangeGoneWithItsOrganization()', 'Campaign · reopenAfterErasureOf()'],
      ['No event recorded', 'No event recorded'],
      'This command changes “Campaign” through forgetExchangeGoneWithItsOrganization(), and that change records no event: nothing on the wall says what happened. Either an event is missing, or the generator cannot see it.',
      true,
    ])
  })

  it('shows the aggregate a command removes without an event, then says no event is recorded', () => {
    const erase = wallOf(
      removedWithoutItsIntention(
        withoutTheEvents(modelOf('campaigns'), 'CampaignErased'),
        'EraseCampaign',
        'erase',
      ),
    ).notes.find((note) => note.slug === 'command:EraseCampaign' && note.kind === 'command')
    const removed = erase?.step.notes.filter((note) => note.kind === 'aggregate') ?? []
    const gaps = erase?.step.notes.filter((note) => note.kind === 'hotspot') ?? []

    expect([removed.map((aggregate) => aggregate.label), gaps.map((gap) => gap.why)]).toEqual([
      ['Campaign'],
      [
        'This command removes “Campaign”, and that removal records no event: nothing on the wall says what happened. Either an event is missing, or the generator cannot see it.',
      ],
    ])
  })

  for (const [order, first] of [
    ['after', true],
    ['before', false],
  ] as const) {
    it(`keeps the hotspot of a change without event clear of an event recorded ${order} it, inside its step`, () => {
      const remove =
        'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\RemoveInactivePeriod\\RemoveInactivePeriod'
      const setUp = {
        from: remove,
        to: 'aggregate:Prospecter\\Core\\Booking\\Domain\\Model\\BookingPage',
        via: 'setUp',
        certain: true,
        when: null,
        arm: null,
        heard: [],
      }
      const mixed = wallOf({
        ...BOOKING,
        links: first ? [setUp, ...BOOKING.links] : [...BOOKING.links, setUp],
      })
      const step = mixed.notes.find((note) => note.slug === 'command:RemoveInactivePeriod')?.step
      const hotspot = step?.notes.find((note) => note.kind === 'hotspot')
      const others = step?.notes.filter((note) => note !== hotspot && !note.port) ?? []

      expect([
        hotspot?.label,
        others.filter((note) => overlaps(hotspot, note)).map((note) => note.label),
        (hotspot?.x ?? 0) + (hotspot?.w ?? 0) <= (step?.width ?? 0),
      ]).toEqual(['No event recorded', [], true])
    })
  }

  it('stands each hotspot of a step a row and a quarter under the one before it', () => {
    const remove =
      'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\RemoveInactivePeriod\\RemoveInactivePeriod'
    const changes = ['setUp', 'prepare', 'tidy'].map((via) => ({
      from: remove,
      to: 'aggregate:Prospecter\\Core\\Booking\\Domain\\Model\\BookingPage',
      via,
      certain: true,
      when: null,
      arm: null,
      heard: [],
    }))
    const stacked = wallOf({ ...BOOKING, links: [...changes, ...BOOKING.links] })
    const step = stacked.notes.find((note) => note.slug === 'command:RemoveInactivePeriod')?.step
    const hotspots = step?.notes.filter((note) => note.kind === 'hotspot') ?? []

    expect(hotspots.slice(1).map((hotspot, index) => hotspot.y - (hotspots[index]?.y ?? 0))).toEqual([
      125, 125,
    ])
  })

  it('keeps the hotspot alone after a command that changes no aggregate', () => {
    const ask = wallOf(modelOf('connectors')).notes.find(
      (note) => note.slug === 'command:AskForAuthorization' && note.kind === 'command',
    )

    expect(
      ask?.step.notes
        .filter((note) => !note.port && note !== ask && note.kind !== 'actor')
        .map((note) => [note.kind, note.why]),
    ).toEqual([
      [
        'hotspot',
        'This command changes no aggregate that records an event: nothing on the wall says what happened. Either an event is missing, or the generator cannot see it.',
      ],
    ])
  })

  it('leads a projection to the view it keeps, touching it, instead of saying it records no event', () => {
    const forget =
      'command:Prospecter\\Core\\Booking\\Application\\Appointment\\ForgetAppointmentOfErasedExchange\\ForgetAppointmentOfErasedExchange'
    const page =
      'readModel:Prospecter\\Core\\Booking\\Application\\BookingPage\\ViewMyBookingPage\\ViewMyBookingPage'
    const projected = wallOf({
      ...BOOKING,
      links: [
        ...BOOKING.links.filter((link) => !(link.from === forget && link.to.startsWith('aggregate:'))),
        { from: forget, to: page, via: null, certain: true, when: null, arm: null, heard: [] },
      ],
    })
    const command = projected.notes.find((note) => note.slug === 'command:ForgetAppointmentOfErasedExchange')
    const kept = command?.step.notes.find((note) => note.kind === 'readModel')

    expect([
      kept?.label,
      overlaps(command, kept),
      (kept?.x ?? 0) + (kept?.w ?? 0) <= (command?.step.width ?? 0),
      command?.step.notes.filter((note) => note.kind === 'hotspot').map((note) => note.label),
    ]).toEqual(['My booking page', true, true, []])
  })

  it('stands the events a command publishes itself under the last aggregate it changes, past its hotspots', () => {
    const prospecting = wallOf(modelOf('prospecting'))
    const command = prospecting.notes.find(
      (note) => note.kind === 'command' && note.label === 'Track follow up',
    )
    const aggregates = command?.step.notes.filter((note) => note.kind === 'aggregate') ?? []
    const published = command?.step.notes.filter((note) => note.kind === 'event') ?? []
    const lastAggregate = Math.max(...aggregates.map((aggregate) => aggregate.y))

    expect([
      aggregates.length > 1,
      published.length > 0,
      published.every((event) => event.y >= lastAggregate + SIZE.sticky - 12),
    ]).toEqual([true, true, true])
  })

  it('tucks what a command asks under the events it publishes', () => {
    const connectors = wallOf(modelOf('connectors'))
    const command = connectors.notes.find((note) => note.kind === 'command' && note.label === 'Import mail')
    const published = command?.step.notes.filter((note) => note.kind === 'event') ?? []
    const ports = command?.step.notes.filter((note) => note.port) ?? []
    const publishedBottom = Math.max(...published.map((event) => event.y + event.h))

    expect([
      published.length > 0,
      ports.length > 0,
      ports.every((port) => port.y >= publishedBottom),
    ]).toEqual([true, true, true])
  })

  it('tucks what a command asks under it, beside the event its policy hears', () => {
    const personalData = modelOf('personal-data')
    const identify =
      'command:Prospecter\\Core\\PersonalData\\Application\\Identification\\IdentifyBooker\\IdentifyBooker'
    const unchanging = wallOf({
      ...personalData,
      links: personalData.links.filter(
        (link) => !(link.from === identify && link.to.startsWith('aggregate:')),
      ),
    })
    const command = unchanging.notes.find((note) => note.slug === 'command:IdentifyBooker')
    const heard = command?.step.notes.filter((note) => note.kind === 'event') ?? []
    const ports = command?.step.notes.filter((note) => note.port) ?? []

    expect([heard.map((event) => event.label), overlaps(command, ports[0])]).toEqual([['Slot booked'], true])
  })

  it('tucks what a projection asks under the views it keeps', () => {
    const open = 'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\OpenBooking\\OpenBooking'
    const views = BOOKING.stickies.filter(
      (sticky) => sticky.type === 'readModel' && sticky.context === 'Booking',
    )
    const projected = wallOf({
      ...BOOKING,
      links: [
        ...BOOKING.links,
        ...views.map((view) => ({
          from: open,
          to: view.id,
          via: null,
          certain: true,
          when: null,
          arm: null,
          heard: [],
        })),
      ],
    })
    const command = projected.notes.find((note) => note.slug === 'command:OpenBooking')
    const kept = command?.step.notes.filter((note) => note.kind === 'readModel') ?? []
    const ports = command?.step.notes.filter((note) => note.port) ?? []
    const keptBottom = Math.max(...kept.map((view) => view.y + view.h))

    expect([kept.length > 1, ports.length > 0, ports.every((port) => port.y >= keptBottom)]).toEqual([
      true,
      true,
      true,
    ])
  })

  it('keeps "in some states" for a view whose offer has no condition, when another view offers the command under one', () => {
    const open = 'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\OpenBooking\\OpenBooking'
    const publicPage =
      'readModel:Prospecter\\Core\\Booking\\Application\\PublicLink\\ViewPublicBookingPage\\ViewPublicBookingPage'
    const conditional = (link: Model['links'][number]): boolean => link.to === open && link.when !== null
    const offered = wallOf({
      ...BOOKING,
      links: [
        ...BOOKING.links.filter(conditional),
        ...BOOKING.links.filter((link) => !conditional(link)),
        { from: publicPage, to: open, via: 'open', certain: false, when: null, arm: null, heard: [] },
      ],
    })
    const offer = offered.edges.find(
      (edge) => edge.from.sticky?.id === publicPage && edge.to.sticky?.id === open,
    )

    expect([offer?.certain, offer?.when]).toEqual([false, null])
  })

  it.each([
    ['operator', 'Platform operator'],
    ['schedule', 'Daily schedule'],
  ])('never asks where a command the %s sends is offered: it looks at no screen', (name, label) => {
    const windows =
      'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\SetWeeklyWindows\\SetWeeklyWindows'
    const page =
      'readModel:Prospecter\\Core\\Booking\\Application\\BookingPage\\ViewMyBookingPage\\ViewMyBookingPage'
    const actor = `actor:${name}`
    const unoffered = wallOf({
      ...BOOKING,
      stickies: [
        ...BOOKING.stickies,
        {
          ...BOOKING.stickies.find((sticky) => sticky.id === 'actor:ROLE_USER'),
          id: actor,
          slug: actor,
          name,
          label,
        } as Model['stickies'][number],
      ],
      links: [
        ...BOOKING.links.filter((link) => link.to !== windows),
        { from: actor, to: windows, via: null, certain: true, when: null, arm: null, heard: [] },
        { from: actor, to: page, via: null, certain: true, when: null, arm: null, heard: [] },
      ],
    })
    const command = unoffered.notes.find((note) => note.slug === 'command:SetWeeklyWindows')

    expect([command?.step.senders.map((sender) => sender.label), command?.step.gap]).toEqual([[label], null])
  })

  it('says nobody sends a command that no actor and no policy sends', () => {
    const remove =
      'command:Prospecter\\Core\\Booking\\Application\\BookingPage\\RemoveInactivePeriod\\RemoveInactivePeriod'
    const unsent = wallOf({
      ...BOOKING,
      links: BOOKING.links.filter((link) => !(link.to === remove && link.from.startsWith('actor:'))),
    })
    const command = unsent.notes.find((note) => note.slug === 'command:RemoveInactivePeriod')

    expect(command?.step.notes.filter((note) => note.kind === 'hotspot').map((note) => note.label)).toEqual([
      'Nobody sends this',
    ])
  })

  it('says nobody calls a read model that no actor reads and nothing takes', () => {
    const unread = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) => ({ ...sticky, readBy: [] })),
    })
    const appointments = unread.notes.find((note) => note.slug === 'readModel:ViewAppointments')

    expect(
      appointments?.step.notes.filter((note) => note.kind === 'hotspot').map((note) => note.label),
    ).toEqual(['Nobody calls this'])
  })

  it('jumps from an event to the policy of this wall that hears it, and back', () => {
    const accounts = wallOf(modelOf('accounts'))
    const register = accounts.notes.find((note) => note.slug === 'policy:RegisterTheFounderPolicy')
    const opened = accounts.notes.find(
      (note) => note.slug === 'published:AccountOpened' && note.jumps.some((jump) => jump.to !== null),
    )

    expect([
      opened?.jumps.filter((jump) => jump.to !== null).map((jump) => jump.to),
      register?.jumps.map((jump) => [jump.to, jump.back]),
    ]).toEqual([[register], [[opened, true]]])
  })

  it('names on a pictogram the other contexts that answer a port, when no published service is seen answering', () => {
    const unanswered = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) => ({
        ...sticky,
        answers: [],
        answeredBy:
          sticky.slug === 'externalSystem:HostAgendas' ? ['Accounts', 'PersonalData'] : sticky.answeredBy,
      })),
    })
    const agendas = unanswered.notes.find((note) => note.slug === 'externalSystem:HostAgendas')

    expect(agendas?.jumps.map((jump) => [jump.href, jump.tip])).toEqual([
      [null, 'Answered by Accounts, Personal data'],
    ])
  })

  it('jumps from a port to the published services that answer it, on their wall', () => {
    const held = wallOf(modelOf('connectors')).notes.find(
      (note) => note.slug === 'externalSystem:HeldExchanges',
    )

    expect(held?.jumps.map((jump) => [jump.href, jump.tip])).toEqual([
      ['../prospecting/#at=readModel%3AViewHeldExchanges', 'Answered by “Held exchanges” · Prospecting'],
      [
        '../prospecting/#at=readModel%3AViewPlannedExchanges',
        'Answered by “Planned exchanges” · Prospecting',
      ],
    ])
  })

  it('points a jump to another wall away, never back', () => {
    expect(
      wall.notes
        .flatMap((note) => note.jumps)
        .filter((jump) => jump.href !== null)
        .every((jump) => !jump.back),
    ).toBe(true)
  })

  it('jumps from a published service to the ports that read it, on their wall', () => {
    expect(noteOf('readModel:ViewAppointments').jumps.map((jump) => jump.href)).toEqual([
      '../connectors/#at=externalSystem%3ABookedLanguages',
      '../personal-data/#at=externalSystem%3ABookers',
      '../prospecting/#at=externalSystem%3ABookedAppointments',
    ])
  })

  it('jumps from a published event to the policies of the other contexts that hear it, on their wall', () => {
    const published = wall.notes.find((note) => note.slug === 'published:SlotBooked')

    expect(published?.jumps.map((jump) => [jump.href, jump.tip])).toEqual([
      ['../personal-data/#at=policy%3AIdentifyBookerPolicy', 'Heard by “Identify booker” · Personal data'],
    ])
  })

  it('draws the policies of other contexts that hear an event once, right of its first copy, and a pictogram on each copy', () => {
    const connectors = wallOf(modelOf('connectors'))
    const copies = connectors.notes.filter((note) => note.slug === 'published:VideoCallLinkCreated')
    const hearers = connectors.notes.filter(
      (note) => note.slug === 'Prospecting/policy:KeepCreatedVideoCallLinkPolicy',
    )

    expect([
      copies.length > 1,
      hearers.map((hearer) => hearer.step === copies[0]?.step),
      copies.every((copy) => copy.jumps.some((jump) => jump.tip.startsWith('Heard by'))),
    ]).toEqual([true, [true], true])
  })

  it('jumps from the event of another context a policy hears to that event, on its wall', () => {
    expect(noteOf('Prospecting/published:ExchangeFactsChanged').jumps.map((jump) => jump.href)).toEqual([
      '../prospecting/#at=published%3AExchangeFactsChanged',
    ])
  })

  it('says on the card of a hotspot of what nothing reaches that it is a suspicion to check', () => {
    const unsent = wallOf({
      ...BOOKING,
      links: BOOKING.links.filter(
        (link) => !(link.from.startsWith('actor:') && link.to.endsWith('\\CloseBooking')),
      ),
      stickies: BOOKING.stickies.map((sticky) => ({ ...sticky, readBy: [] })),
    })
    const whys = unsent.notes
      .filter((note) => note.label === 'Nobody sends this' || note.label === 'Nobody calls this')
      .map((note) => note.why)

    expect(whys).toEqual([
      'No controller, no tool of the MCP server and no class of another context reads this view. It is a suspicion to check: the analysis follows the calls it reads, and a dynamic call escapes it.',
      'No controller, no command of the console, no daily task, no tool of the MCP server and no policy sends this command. It is a suspicion to check: the analysis follows the calls it reads, and a dynamic call escapes it.',
    ])
  })

  it('touches the command nobody sends with its hotspot, without an arrow', () => {
    const unsent = wallOf({
      ...BOOKING,
      links: BOOKING.links.filter(
        (link) => !(link.from.startsWith('actor:') && link.to.endsWith('\\CloseBooking')),
      ),
    })
    const edge = unsent.edges.find((candidate) => candidate.from.label === 'Nobody sends this')

    expect([edge?.to.label, edge?.certain, edge?.drawn]).toEqual(['Close booking', true, false])
  })

  it('names the wall a published service is read from, and the port that reads it', () => {
    expect(noteOf('readModel:ViewAppointments').jumps.map((jump) => jump.tip)).toEqual([
      'Read by “Booked languages” · Connectors',
      'Read by “Bookers” · Personal data',
      'Read by “Booked appointments” · Prospecting',
    ])
  })

  it('jumps from a published service to no wall for a reader of no context', () => {
    const appointments =
      'readModel:Prospecter\\Core\\Booking\\Contract\\Service\\ViewAppointments\\ViewAppointments'
    const readByTheDelivery = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) =>
        sticky.id === appointments
          ? { ...sticky, readBy: [{ context: null, slug: null, label: 'AgendaReader' }] }
          : sticky,
      ),
    })

    expect(readByTheDelivery.notes.find((note) => note.sticky?.id === appointments)?.jumps).toEqual([])
  })

  it('names the wall an event a policy hears comes from', () => {
    expect(noteOf('Prospecting/published:ExchangeFactsChanged').jumps.map((jump) => jump.tip)).toEqual([
      'Heard from “Exchange facts changed” · Prospecting',
    ])
  })

  it('puts no pictogram on a port that no other context answers', () => {
    const unanswered = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) => ({ ...sticky, answers: [], answeredBy: [] })),
    })

    expect(unanswered.notes.filter((note) => note.port).flatMap((note) => note.jumps)).toEqual([])
  })

  it('puts a use case of no module of a context with modules in a lane of the application', () => {
    const rootless = wallOf({
      ...BOOKING,
      stickies: BOOKING.stickies.map((sticky) =>
        sticky.slug === 'command:CloseBooking' ? { ...sticky, module: null } : sticky,
      ),
    })

    expect(rootless.lanes.map((lane) => lane.name)).toContain('Application')
  })

  it("lays another context's post-it on a piece of its paper", () => {
    const identify = noteOf('PersonalData/policy:IdentifyBookerPolicy')

    expect(identify.step.strips.find((strip) => strip.note === identify)?.context).toBe('Personal data')
  })
})

/** The actor post-its of a use case's step, against its left edge, from its top down. */
function actorsBefore(useCase: Note | undefined): Note[] {
  if (useCase === undefined) return []
  return useCase.step.notes
    .filter(
      (note) =>
        note.kind === 'actor' &&
        !note.badge &&
        Math.abs(note.x + note.w - useCase.x) <= 2 &&
        note.y >= useCase.y - 2,
    )
    .sort((one, other) => one.y - other.y)
}

function overlaps(a: Note | undefined, b: Note | undefined): boolean {
  if (a === undefined || b === undefined) return false
  return a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h
}
