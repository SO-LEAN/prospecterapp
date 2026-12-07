import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The page that a booking page's public link opens. Anyone opens it without signing in (ADR 0148, 0151, 0153). */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theVisitor = vi.hoisted(() => ({ timeZone: 'Europe/Paris' }))

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => null,
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
  },
}))

vi.mock('@/shared/lib/time-zone', () => ({ readerTimeZone: () => theVisitor.timeZone }))

const CODE = 'AbCdEfGhIjKlMnOpQrStUv'

const answer = (status: number, body: unknown) =>
  Response.json(body, {
    status,
    headers: status >= 400 ? { 'Content-Type': 'application/problem+json' } : {},
  })

const theApiAnswers = (status: number, body: unknown) =>
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    expect(new URL(request.url).pathname).toBe(`/api/booking-pages/${CODE}`)
    return answer(status, body)
  })

/** The page, then the booking. The test keeps what the booker sent, and the API answers as told. */
const theApiBooks = (status: number, body: unknown, page = anOpenPage()) => {
  const sent: unknown[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    if (request.method === 'POST') {
      expect(new URL(request.url).pathname).toBe(`/api/booking-pages/${CODE}/appointments`)
      sent.push(await request.json())
      return answer(status, body)
    }
    return answer(200, page)
  })
  return sent
}

/** A person takes a few seconds to fill in the form. The clock moves on meanwhile, and the page sends the time it showed the form. */
async function iFillTheFormFor(channel: 'Appel' | 'Visio', slot: string) {
  const user = userEvent.setup()
  await renderTheSpaAt(`/booking/${CODE}`)
  await user.click(await screen.findByRole('radio', { name: channel }))
  await user.click(screen.getByRole('button', { name: slot }))
  await user.type(screen.getByLabelText('Prénom'), 'Ada')
  await user.type(screen.getByLabelText('Nom'), 'Lovelace')
  await user.type(screen.getByLabelText(/^Téléphone/), '06 12 34 56 78')
  await user.type(screen.getByLabelText('E-mail'), 'ada@acme.fr')
  return user
}

/** Only the phone number typed in a call's form, on an open page. */
async function iTypeThePhone(number: string) {
  theApiBooks(201, {})
  const user = userEvent.setup()
  await renderTheSpaAt(`/booking/${CODE}`)
  await user.click(await screen.findByRole('radio', { name: 'Appel' }))
  await user.click(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' }))
  const phone = screen.getByLabelText(/^Téléphone/)
  await user.type(phone, number)
  return phone
}

/** jsdom loads no image: the avatar would keep its initials. */
const theBrowserLoadsEveryImage = () => {
  vi.spyOn(HTMLImageElement.prototype, 'complete', 'get').mockReturnValue(true)
  vi.spyOn(HTMLImageElement.prototype, 'naturalWidth', 'get').mockReturnValue(1)
}

/** A slot the booker may choose, or one when the host is busy. */
const free = (start: string) => ({ start, taken: false })
const taken = (start: string) => ({ start, taken: true })

const anOpenPage = (channels: string[] = ['call', 'videoCall'], slotMinutes = 15) => ({
  open: true,
  slotMinutes,
  host: {
    firstName: 'Camille',
    lastName: 'Martin',
    picture: {
      url: 'https://static.test/camille.jpg',
      smallUrl: 'https://static.test/small/camille.jpg',
      mediumUrl: 'https://static.test/medium/camille.jpg',
    },
    organization: 'SOLEAN IT',
  },
  channels,
  timeZone: 'Europe/Paris',
  days: [
    { day: '2026-11-24', slots: [free('2026-11-24T09:00:00+01:00'), free('2026-11-24T09:15:00+01:00')] },
    { day: '2026-11-25', slots: [] },
  ],
})

/** The 14 days a page offers, from Tuesday 24 November to Monday 7 December, each with one slot at 9h00. */
const twoWeeksOfDays = () =>
  Array.from({ length: 14 }, (_, offset) => {
    const day = new Date(Date.UTC(2026, 10, 24 + offset)).toISOString().slice(0, 10)
    return { day, slots: [free(`${day}T09:00:00+01:00`)] }
  })

const anOpenPageOfTwoWeeks = () => ({ ...anOpenPage(), days: twoWeeksOfDays() })

const SOLEAN_LOGO = {
  url: 'https://static.test/solean.png',
  smallUrl: 'https://static.test/small/solean.png',
  mediumUrl: 'https://static.test/medium/solean.png',
}

const anOpenPageOfAnAccountWithALogo = () => {
  const page = anOpenPage()
  return { ...page, host: { ...page.host, organizationLogo: SOLEAN_LOGO } }
}

/** The API says an account without a logo by a null logo. */
const anOpenPageOfAnAccountWithoutLogo = () => {
  const page = anOpenPage()
  return { ...page, host: { ...page.host, organizationLogo: null } }
}

/** The screen the page lays out on: wide from 640 px, a phone below. */
const theScreenIs = (width: 'wide' | 'a phone') => {
  vi.spyOn(window, 'matchMedia').mockImplementation(
    (query: string) =>
      ({
        matches: width === 'wide' && query === '(min-width: 40rem)',
        media: query,
        onchange: null,
        addEventListener() {},
        removeEventListener() {},
        addListener() {},
        removeListener() {},
        dispatchEvent: () => false,
      }) as MediaQueryList,
  )
}

/** A week from Tuesday 24 November, each day with the given slots at their Paris times, the others without any. */
const aWeekWith = (slotsByDay: Record<string, string[]>) =>
  Array.from({ length: 7 }, (_, offset) => {
    const day = new Date(Date.UTC(2026, 10, 24 + offset)).toISOString().slice(0, 10)
    return { day, slots: (slotsByDay[day] ?? []).map((time) => free(`${day}T${time}:00+01:00`)) }
  })

/** What a day's column shows, row by row: a slot's hour, '' for an empty cell, '…' for the gap between two hours. */
const theCellsOf = (dayName: string) =>
  Array.from(screen.getByRole('group', { name: dayName }).children)
    .filter((cell) => cell.tagName !== 'LEGEND')
    .map((cell) =>
      cell.getAttribute('data-cell') === 'gap'
        ? '…'
        : cell.getAttribute('data-cell') === 'empty'
          ? ''
          : cell.textContent,
    )

/** The days the booker sees, by their names. */
const theDaysShown = async () => {
  const when = await screen.findByRole('group', { name: /^Quand/ })
  return within(when)
    .getAllByRole('group')
    .map((day) => day.getAttribute('aria-label'))
}

afterEach(() => {
  vi.restoreAllMocks()
  theApi.mockReset()
  theVisitor.timeZone = 'Europe/Paris'
})

describe('the public page of a booking', () => {
  it('says whom the booker meets, for which organization, for how long', async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByRole('heading', { name: 'Camille Martin' })).toBeInTheDocument()
    expect(screen.getByText('SOLEAN IT')).toBeInTheDocument()
    expect(
      screen.getByText(
        'Choisissez un créneau de 15 minutes. Vous recevez une invitation à l’adresse indiquée.',
      ),
    ).toBeInTheDocument()
  })

  it('says how long its slots last when its host chose half an hour', async () => {
    theApiAnswers(200, anOpenPage(['videoCall'], 30))

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(
      await screen.findByText(
        'Choisissez un créneau de 30 minutes. Vous recevez une invitation à l’adresse indiquée.',
      ),
    ).toBeInTheDocument()
  })

  it('recalls the range of a slot of half an hour', async () => {
    theApiAnswers(200, anOpenPage(['videoCall'], 30))

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' }))

    expect(screen.getByText('mar. 24 nov. · 9h00 à 9h30 · Visio')).toBeInTheDocument()
  })

  it('shows the photo of its host', async () => {
    theBrowserLoadsEveryImage()
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    await screen.findByRole('heading', { name: 'Camille Martin' })
    expect(document.querySelector('img')).toHaveAttribute('src', 'https://static.test/medium/camille.jpg')
  })

  it("shows Prospecter's brand at the panel's top when its host's account has no logo", async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    const panel = (await screen.findByRole('heading', { name: 'Camille Martin' })).closest('header')
    expect(panel?.firstElementChild?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
  })

  it("names its host's organization under the host's name when its account has no logo", async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    const name = await screen.findByRole('heading', { name: 'Camille Martin' })
    expect(name.nextElementSibling).toHaveTextContent('SOLEAN IT')
  })

  it("says « Propulsé par Prospecter » discreetly at its foot, with the brand's petrol tile", async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    const foot = (await screen.findByText('Propulsé par Prospecter')).closest('footer')
    expect(foot).toHaveClass('text-muted-foreground')
    expect(foot?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(foot?.previousElementSibling?.querySelector('header')).toBeInTheDocument()
  })

  it("shows the logo of its host's account at the panel's top, outlined by a thin white contour", async () => {
    theApiAnswers(200, anOpenPageOfAnAccountWithALogo())

    await renderTheSpaAt(`/booking/${CODE}`)

    await screen.findByRole('heading', { name: 'Camille Martin' })
    const logo = document.querySelector(`img[src="${SOLEAN_LOGO.mediumUrl}"]`)
    expect(logo).toHaveClass('white-contour')
    expect(document.querySelector('header')?.firstElementChild).toBe(logo?.parentElement)
  })

  it("shows no Prospecter brand in its panel when its host's account has a logo", async () => {
    theApiAnswers(200, anOpenPageOfAnAccountWithALogo())

    await renderTheSpaAt(`/booking/${CODE}`)

    const panel = (await screen.findByRole('heading', { name: 'Camille Martin' })).closest('header')
    expect(panel?.querySelector('rect')).toBeNull()
  })

  it('shows the free slots of each day on the clock of Paris, a day without slot greyed', async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    const when = await screen.findByRole('group', { name: /^Quand/ })
    const tuesday = within(when).getByRole('group', { name: 'mar. 24 nov.' })
    expect(
      within(tuesday)
        .getAllByRole('button')
        .map((slot) => slot.textContent),
    ).toEqual(['9h00', '9h15'])
    expect(
      within(screen.getByRole('group', { name: 'mer. 25 nov.' })).getByText('Aucun créneau'),
    ).toBeInTheDocument()
    expect(screen.getByText('Heures de Paris (Europe/Paris)')).toBeInTheDocument()
  })

  it('keeps a taken slot in its place, which the booker cannot choose and which says only that it is taken', async () => {
    theApiAnswers(200, {
      ...anOpenPage(),
      days: [
        {
          day: '2026-11-24',
          slots: [
            free('2026-11-24T09:00:00+01:00'),
            taken('2026-11-24T09:15:00+01:00'),
            free('2026-11-24T09:30:00+01:00'),
          ],
        },
      ],
    })

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('radio', { name: 'Appel' }))

    const tuesday = screen.getByRole('group', { name: 'mar. 24 nov.' })
    expect(
      within(tuesday)
        .getAllByRole('button')
        .map((slot) => [slot.textContent, slot.getAttribute('aria-label'), slot.hasAttribute('disabled')]),
    ).toEqual([
      ['9h00', 'mardi 24 novembre 2026 à 9h00', false],
      ['9h15', 'mardi 24 novembre 2026 à 9h15, pris', true],
      ['9h30', 'mardi 24 novembre 2026 à 9h30', false],
    ])
    expect(within(tuesday).getByRole('button', { name: /pris$/ })).toHaveClass('bg-muted', 'line-through')
  })

  it('converts the slots to the clock of a visitor elsewhere', async () => {
    theVisitor.timeZone = 'Europe/London'
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    const tuesday = await screen.findByRole('group', { name: 'mar. 24 nov.' })
    expect(
      within(tuesday)
        .getAllByRole('button')
        .map((slot) => slot.textContent),
    ).toEqual(['8h00', '8h15'])
    expect(within(tuesday).getAllByRole('button')[0]).toHaveAccessibleName('mardi 24 novembre 2026 à 8h00')
    expect(
      screen.getByText('Heures de London (Europe/London), converties depuis l’heure de Paris'),
    ).toBeInTheDocument()
  })

  it('offers the channels of its host only, then a slot of the channel chosen', async () => {
    theApiAnswers(200, anOpenPage(['videoCall']))

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByRole('radio', { name: 'Visio' })).toBeChecked()
    expect(screen.queryByRole('radio', { name: 'Appel' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h15' }))
    expect(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h15' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    expect(screen.getByText('mar. 24 nov. · 9h15 à 9h30 · Visio')).toBeInTheDocument()
  })

  it('lets the booker choose a slot with the keyboard', async () => {
    theApiAnswers(200, anOpenPage())
    const user = userEvent.setup()

    await renderTheSpaAt(`/booking/${CODE}`)
    await user.click(await screen.findByRole('radio', { name: 'Appel' }))
    await user.tab()
    await user.keyboard('{Enter}')

    expect(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
  })

  it('waits for a channel before a slot when its host offers several', async () => {
    theApiAnswers(200, anOpenPage())

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' })).toBeDisabled()
    await userEvent.click(screen.getByRole('radio', { name: 'Appel' }))
    expect(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' })).toBeEnabled()
  })

  it('says no slot is available when it offers none, without saying why', async () => {
    theApiAnswers(200, { open: false, host: null, channels: [], timeZone: null, days: [], slotMinutes: null })

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByText('Aucun créneau n’est disponible pour le moment.')).toBeInTheDocument()
  })

  it.each([
    ['closed', { open: false }],
    ['without its host', { host: null }],
    ['without its clock', { timeZone: null }],
    ['without its slots’ duration', { slotMinutes: null }],
  ])('offers no slot when the page is %s', async (_, missing) => {
    theApiAnswers(200, { ...anOpenPage(), ...missing })

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByText('Aucun créneau n’est disponible pour le moment.')).toBeInTheDocument()
  })

  it('recalls the slot chosen above the form, and why the booker gives their details', async () => {
    theApiAnswers(200, anOpenPage(['videoCall']))

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' }))

    expect(screen.getByText('mar. 24 nov. · 9h00 à 9h15 · Visio')).toBeInTheDocument()
    expect(
      screen.getByText(
        /^Vos coordonnées servent à organiser ce rendez-vous\s: votre e-mail est confié à Google, dont l’agenda vous invite\. Elles sont effacées sous 30 jours si nous ne poursuivons pas\.$/,
      ),
    ).toBeInTheDocument()
    expect(screen.getByLabelText(/^Objet/)).not.toBeRequired()
    expect(screen.getByText('Lien personnel, sans compte à créer')).toBeInTheDocument()
  })

  it('books the slot with what the booker said, then says the invitation and the link of the video call come', async () => {
    const sent = theApiBooks(201, {
      slot: '2026-11-24T09:00:00+01:00',
      channel: 'videoCall',
      email: 'ada@acme.fr',
    })

    const user = await iFillTheFormFor('Visio', 'mardi 24 novembre 2026 à 9h00')
    await user.type(screen.getByLabelText(/^Objet/), 'Mission data en mars')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(await screen.findByText('C’est réservé !')).toBeInTheDocument()
    expect(screen.getByText('Vous allez recevoir une invitation à ada@acme.fr.')).toBeInTheDocument()
    expect(screen.getByText('Le lien de la visio est dans l’invitation.')).toBeInTheDocument()
    expect(sent).toEqual([
      {
        slot: '2026-11-24T09:00:00+01:00',
        channel: 'videoCall',
        firstName: 'Ada',
        lastName: 'Lovelace',
        phone: '06 12 34 56 78',
        email: 'ada@acme.fr',
        subject: 'Mission data en mars',
        website: '',
        formShownAt: expect.any(String),
      },
    ])
  })

  it('says its host calls the booker of a call at the number they gave, in the international format', async () => {
    theApiBooks(201, { slot: '2026-11-24T09:15:00+01:00', channel: 'call', email: 'ada@acme.fr' })

    const user = await iFillTheFormFor('Appel', 'mardi 24 novembre 2026 à 9h15')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(await screen.findByText('Camille vous appellera au +33 6 12 34 56 78.')).toBeInTheDocument()
  })

  it('says a number the page cannot read as the booker typed it', async () => {
    theApiBooks(201, { slot: '2026-11-24T09:15:00+01:00', channel: 'call', email: 'ada@acme.fr' })

    const user = await iFillTheFormFor('Appel', 'mardi 24 novembre 2026 à 9h15')
    const phone = screen.getByLabelText(/^Téléphone/)
    await user.clear(phone)
    await user.type(phone, '+000000')
    expect(phone).toHaveValue('+000000')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(await screen.findByText('Camille vous appellera au +000000.')).toBeInTheDocument()
  })

  it('tells a booker who has an appointment already when it is, and to write or call its host for another', async () => {
    theApiBooks(422, {
      title: 'Validation Failed',
      status: 422,
      detail: 'You already have an appointment',
      reason: 'alreadyBooked',
      violations: [
        {
          propertyPath: 'email',
          title: 'You already have an appointment',
          reason: 'alreadyBooked',
          context: { appointment: '2026-11-24T09:00:00+01:00' },
        },
      ],
    })

    const user = await iFillTheFormFor('Appel', 'mardi 24 novembre 2026 à 9h15')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(
      await screen.findByText(
        'Vous avez déjà un rendez-vous le mar. 24 nov. · 9h00. Pour un autre rendez-vous, écrivez ou téléphonez à Camille.',
      ),
    ).toBeInTheDocument()
  })

  it('sends the booker back to the slots when theirs was just taken, read again', async () => {
    theApiBooks(422, {
      title: 'Validation Failed',
      status: 422,
      detail: 'This slot was just taken',
      reason: 'slotNotFree',
      violations: [
        { propertyPath: 'slot', title: 'This slot was just taken', reason: 'slotNotFree', context: {} },
      ],
    })

    const user = await iFillTheFormFor('Appel', 'mardi 24 novembre 2026 à 9h15')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(
      await screen.findByText('Ce créneau vient d’être pris : choisissez-en un autre.'),
    ).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Réserver ce créneau' })).not.toBeInTheDocument()
    expect(theApi.mock.calls.filter(([request]) => (request as Request).method === 'GET')).toHaveLength(2)
  })

  it('tells the booker in their words a refusal they cannot correct, never as the API worded it', async () => {
    theApiBooks(422, {
      title: 'Validation Failed',
      status: 422,
      detail: 'formShownAt: This value is not a valid datetime.',
      violations: [{ propertyPath: 'formShownAt', title: 'This value is not a valid datetime.' }],
    })

    const user = await iFillTheFormFor('Visio', 'mardi 24 novembre 2026 à 9h00')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(
      await screen.findByText('Votre réservation n’a pas abouti : réessayez dans un instant.'),
    ).toBeInTheDocument()
    expect(screen.queryByText('This value is not a valid datetime.')).not.toBeInTheDocument()
  })

  it('tells the booker a refusal of the whole booking in the words it has for it', async () => {
    theApiBooks(422, {
      title: 'Validation Failed',
      status: 422,
      detail: 'This channel is not offered',
      reason: 'channelNotOffered',
      violations: [{ propertyPath: '', title: 'This channel is not offered', reason: 'channelNotOffered' }],
    })

    const user = await iFillTheFormFor('Visio', 'mardi 24 novembre 2026 à 9h00')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(await screen.findByText('Ce canal n’est pas proposé.')).toBeInTheDocument()
  })

  it('formats a French phone as the booker types it', async () => {
    const phone = await iTypeThePhone('0612345678')

    expect(phone).toHaveValue('06 12 34 56 78')
  })

  it('formats an international phone as its country writes it', async () => {
    const phone = await iTypeThePhone('+32470123456')

    expect(phone).toHaveValue('+32 470 12 34 56')
  })

  it('refuses to send a form without its phone', async () => {
    const sent = theApiBooks(201, {})

    const user = userEvent.setup()
    await renderTheSpaAt(`/booking/${CODE}`)
    await user.click(await screen.findByRole('radio', { name: 'Appel' }))
    await user.click(screen.getByRole('button', { name: 'mardi 24 novembre 2026 à 9h00' }))
    await user.type(screen.getByLabelText('Prénom'), 'Ada')
    await user.type(screen.getByLabelText('Nom'), 'Lovelace')
    await user.type(screen.getByLabelText('E-mail'), 'ada@acme.fr')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))

    expect(await screen.findByText('Ce champ est obligatoire.')).toBeInTheDocument()
    expect(sent).toEqual([])
  })
})

describe('the confirmation of a booking', () => {
  /** The booker books a video call on the given page, then the page says « C'est réservé ! ». */
  async function iBookASlotOn(page: ReturnType<typeof anOpenPage>) {
    theApiBooks(201, { slot: '2026-11-24T09:00:00+01:00', channel: 'videoCall', email: 'ada@acme.fr' }, page)
    const user = await iFillTheFormFor('Visio', 'mardi 24 novembre 2026 à 9h00')
    await user.click(screen.getByRole('button', { name: 'Réserver ce créneau' }))
    await screen.findByText('C’est réservé !')
  }

  /** What the confirmation shows above its card. */
  const theConfirmationTop = () => screen.getByRole('main').firstElementChild?.firstElementChild

  it("shows the logo of its host's account at its top, outlined by a thin white contour", async () => {
    await iBookASlotOn(anOpenPageOfAnAccountWithALogo())

    const logo = theConfirmationTop()?.querySelector(`img[src="${SOLEAN_LOGO.mediumUrl}"]`)
    expect(logo).toHaveClass('white-contour')
  })

  it("shows no Prospecter brand at its top when its host's account has a logo", async () => {
    await iBookASlotOn(anOpenPageOfAnAccountWithALogo())

    expect(theConfirmationTop()?.querySelector('rect')).toBeNull()
    expect(theConfirmationTop()).not.toHaveTextContent('Prospecter')
  })

  it("shows Prospecter's brand at its top when its host's account has no logo", async () => {
    await iBookASlotOn(anOpenPageOfAnAccountWithoutLogo())

    expect(theConfirmationTop()?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(theConfirmationTop()).toHaveTextContent('Prospecter')
  })

  it("says « Propulsé par Prospecter » discreetly at its foot, with the brand's petrol tile", async () => {
    await iBookASlotOn(anOpenPageOfAnAccountWithALogo())

    const foot = screen.getByText('Propulsé par Prospecter').closest('footer')
    expect(foot).toHaveClass('text-muted-foreground')
    expect(foot?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(foot?.previousElementSibling).toHaveTextContent('C’est réservé !')
  })
})

describe('the days on a booking’s public page', () => {
  it('shows the first week offered on one row of a wide screen', async () => {
    theScreenIs('wide')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await theDaysShown()).toEqual([
      'mar. 24 nov.',
      'mer. 25 nov.',
      'jeu. 26 nov.',
      'ven. 27 nov.',
      'sam. 28 nov.',
      'dim. 29 nov.',
      'lun. 30 nov.',
    ])
  })

  it('shows the next days once the booker presses the right arrow', async () => {
    theScreenIs('wide')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'Jours suivants' }))

    expect(await theDaysShown()).toEqual([
      'mar. 1 déc.',
      'mer. 2 déc.',
      'jeu. 3 déc.',
      'ven. 4 déc.',
      'sam. 5 déc.',
      'dim. 6 déc.',
      'lun. 7 déc.',
    ])
  })

  it('disables the right arrow on the last days', async () => {
    theScreenIs('wide')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)
    const next = await screen.findByRole('button', { name: 'Jours suivants' })
    expect(next).toBeEnabled()
    await userEvent.click(next)

    expect(next).toBeDisabled()
  })

  it('brings the previous days back once the booker presses the left arrow', async () => {
    theScreenIs('wide')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'Jours suivants' }))
    await userEvent.click(screen.getByRole('button', { name: 'Jours précédents' }))

    expect(await theDaysShown()).toEqual([
      'mar. 24 nov.',
      'mer. 25 nov.',
      'jeu. 26 nov.',
      'ven. 27 nov.',
      'sam. 28 nov.',
      'dim. 29 nov.',
      'lun. 30 nov.',
    ])
  })

  it('disables the left arrow on the first days', async () => {
    theScreenIs('wide')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)

    expect(await screen.findByRole('button', { name: 'Jours précédents' })).toBeDisabled()
  })

  it('shows fewer days at a time on a phone, and the next ones with the same arrow', async () => {
    theScreenIs('a phone')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)
    expect(await theDaysShown()).toEqual(['mar. 24 nov.', 'mer. 25 nov.', 'jeu. 26 nov.'])
    await userEvent.click(screen.getByRole('button', { name: 'Jours suivants' }))

    expect(await theDaysShown()).toEqual(['ven. 27 nov.', 'sam. 28 nov.', 'dim. 29 nov.'])
  })

  it('aligns the hours of the days shown, a day leaving empty the hours it has no slot at', async () => {
    theScreenIs('wide')
    theApiAnswers(200, {
      ...anOpenPage(),
      days: aWeekWith({ '2026-11-24': ['09:00', '09:15'], '2026-11-30': ['09:30', '09:45'] }),
    })

    await renderTheSpaAt(`/booking/${CODE}`)
    await screen.findByRole('group', { name: 'mar. 24 nov.' })

    expect([theCellsOf('mar. 24 nov.'), theCellsOf('lun. 30 nov.')]).toEqual([
      ['9h00', '9h15', '', ''],
      ['', '', '9h30', '9h45'],
    ])
  })

  it('leaves a gap between two windows of a day, where the hours follow without touching', async () => {
    theScreenIs('wide')
    theApiAnswers(200, {
      ...anOpenPage(),
      days: aWeekWith({ '2026-11-30': ['13:30', '13:45', '18:00', '18:15'] }),
    })

    await renderTheSpaAt(`/booking/${CODE}`)
    await screen.findByRole('group', { name: 'lun. 30 nov.' })

    expect(theCellsOf('lun. 30 nov.')).toEqual(['13h30', '13h45', '…', '18h00', '18h15'])
  })

  it('takes its rows from the days now shown once the booker goes to the next days', async () => {
    theScreenIs('wide')
    const twoWeeks = twoWeeksOfDays().map((each) => ({
      ...each,
      slots: [free(`${each.day}T${each.day < '2026-12-01' ? '09:00' : '14:00'}:00+01:00`)],
    }))
    theApiAnswers(200, { ...anOpenPage(), days: twoWeeks })

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'Jours suivants' }))
    await screen.findByRole('group', { name: 'mar. 1 déc.' })

    expect(theCellsOf('mar. 1 déc.')).toEqual(['14h00'])
  })

  it('brings the first days back once a phone turned wide', async () => {
    theScreenIs('a phone')
    theApiAnswers(200, anOpenPageOfTwoWeeks())

    await renderTheSpaAt(`/booking/${CODE}`)
    await userEvent.click(await screen.findByRole('button', { name: 'Jours suivants' }))
    theScreenIs('wide')
    await userEvent.click(screen.getByRole('radio', { name: 'Appel' }))
    await userEvent.click(screen.getByRole('button', { name: 'Jours précédents' }))

    expect(await theDaysShown()).toEqual([
      'mar. 24 nov.',
      'mer. 25 nov.',
      'jeu. 26 nov.',
      'ven. 27 nov.',
      'sam. 28 nov.',
      'dim. 29 nov.',
      'lun. 30 nov.',
    ])
  })
})
