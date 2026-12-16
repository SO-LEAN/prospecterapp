import { devices, type Locator, type Page } from '@playwright/test'
import { expect, test } from './fixtures'
import { signInOncePerFile } from './sign-in'

const openSignedIn = signInOncePerFile()

/** The map places only what a search finds: the demonstration's Babbage & Co, in Colmar. */
const THE_ORGANIZATIONS_MAP = '/organizations?view=map&q=Babbage'

/*
 * Headless Chromium hands the synthesized touches to the page but never scrolls or zooms the page itself: the
 * journeys check what the browsers obey, the viewport and the touch-action of the page, and the gesture events of
 * Safari; how a real phone obeys them is the QA journey's.
 */
const { defaultBrowserType: _, ...aPhone } = devices['Pixel 7']
test.use(aPhone)

/*
 * A route that rewrites an answer may still be reading one when the test ends. So each test drops its routes at its
 * end, and ignores what they throw after that.
 */
test.afterEach(({ page }) => page.unrouteAll({ behavior: 'ignoreErrors' }))

const ENLARGED = 2
const PINCH_START = 40
const PINCH_STEPS = 10
const PAGE_SCROLL_ONLY = 'pan-x pan-y'
const NO_PAGE_ZOOM = /maximum-scale=1\b.*user-scalable=no/
const A_NARROW_PHONE = { width: 390, height: 844 }
const A_LONG_PERSON_NAME = { firstName: 'Marie-Christine', lastName: 'de La Rochefoucauld-Montbel' }
const A_LONG_NAME = 'Compagnie Générale des Établissements Michelin et de leurs Filiales Européennes'

/*
 * Off the center of the map, where a single marker is centered and the double of the tiles is a plain background:
 * zoomed around that point, the marker moves away from it, whatever the organizations placed.
 */
const PINCH_ACROSS = 1 / 4

async function aQuarterAcross(target: Locator) {
  const box = await target.boundingBox()
  if (!box) throw new Error(`${target} is not on the screen`)
  return { x: box.x + box.width * PINCH_ACROSS, y: box.y + box.height / 2 }
}

/** Two fingers moving apart from a quarter across the target, as a phone reports them. */
async function pinchToEnlarge(page: Page, target: Locator) {
  const touchScreen = await page.context().newCDPSession(page)
  const { x, y } = await aQuarterAcross(target)
  const fingersApart = (spread: number) => [
    { x: x - spread, y, id: 0 },
    { x: x + spread, y, id: 1 },
  ]
  await touchScreen.send('Input.dispatchTouchEvent', {
    type: 'touchStart',
    touchPoints: fingersApart(PINCH_START),
  })
  for (let step = 1; step <= PINCH_STEPS; step++) {
    const spread = PINCH_START * (1 + ((ENLARGED - 1) * step) / PINCH_STEPS)
    await touchScreen.send('Input.dispatchTouchEvent', {
      type: 'touchMove',
      touchPoints: fingersApart(spread),
    })
  }
  await touchScreen.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] })
}

/** What Safari sends on a pinch: cancelled, Safari does not zoom the page. */
function safariPinchOn(target: Locator) {
  return target.evaluate((element) => {
    const pinch = new Event('gesturestart', { bubbles: true, cancelable: true })
    element.dispatchEvent(pinch)
    return pinch.defaultPrevented
  })
}

function mapOf(page: Page) {
  return page.locator('.maplibregl-map')
}

function widthBeyondTheScreen(page: Page) {
  return page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
}

async function theOrganizationsMap(page: Page) {
  await openSignedIn(page, THE_ORGANIZATIONS_MAP)
  await expect(page.locator('.maplibregl-marker').first()).toBeVisible()
  await page.waitForLoadState('networkidle')
}

test('on a phone, pinching the map zooms the map', async ({ page }) => {
  await theOrganizationsMap(page)
  await mapOf(page).scrollIntoViewIfNeeded()
  const before = await mapOf(page).screenshot()

  await pinchToEnlarge(page, mapOf(page))

  await expect.poll(() => mapOf(page).screenshot(), 'the map zoomed').not.toEqual(before)
})

test('on a phone, the page never zooms, on the map or out of it, and a finger on the map scrolls it', async ({
  page,
}) => {
  await theOrganizationsMap(page)
  const theText = page.getByRole('heading', { name: 'Organisations', exact: true })

  await expect(page.locator('meta[name=viewport]')).toHaveAttribute('content', NO_PAGE_ZOOM)
  await expect(theText).toHaveCSS('touch-action', PAGE_SCROLL_ONLY)
  await expect(mapOf(page).locator('..'), 'a finger on the map scrolls the page').toHaveCSS(
    'touch-action',
    PAGE_SCROLL_ONLY,
  )
  expect(await safariPinchOn(theText), 'Safari kept from zooming the page').toBe(true)
  expect(await safariPinchOn(mapOf(page)), 'over the map too').toBe(true)
})

test('on a phone, a double tap while scrolling a list does not zoom the page', async ({ page }) => {
  await openSignedIn(page, '/organizations')

  await expect(page.getByRole('main').getByRole('link').first()).toHaveCSS('touch-action', PAGE_SCROLL_ONLY)
})

/** The organizations listed carry a name too long for a phone, whatever the local data say of them. */
async function organizationsWithALongName(page: Page) {
  await page.route(
    (url) => url.pathname === '/api/organizations',
    async (route) => {
      const response = await route.fetch()
      const slice = await response.json()
      await route.fulfill({
        response,
        json: {
          ...slice,
          items: slice.items.map((organization: object) => ({ ...organization, name: A_LONG_NAME })),
        },
      })
    },
  )
}

const A_LONG_EMAIL = 'marie-christine.de-la-rochefoucauld-montbel@compagnie-generale-michelin.example'
const A_LONG_PERSON_NAME_WRITTEN = `${A_LONG_PERSON_NAME.firstName} ${A_LONG_PERSON_NAME.lastName}`

type Named = { interlocutor: { name: string }; organization?: { name: string } }

/** An item of « À traiter » or of my day, with names too long for a phone. */
const withLongNames = <Item extends Named>(item: Item): Item => ({
  ...item,
  interlocutor: { ...item.interlocutor, name: A_LONG_PERSON_NAME_WRITTEN },
  organization: item.organization && { ...item.organization, name: A_LONG_NAME },
})

/** A contact to attach whose name and email are too long for a phone, put at the end of « À traiter ». */
const aContactToAttachWithALongName = {
  id: '0190a1c0-0000-7000-8000-0000000e2e00',
  name: A_LONG_PERSON_NAME,
  email: A_LONG_EMAIL,
  lastMeetingAt: '2026-11-02T09:00:00.000Z',
  erasableFrom: '2099-01-01T00:00:00.000Z',
  _links: { self: { href: '/api/contacts/0190a1c0-0000-7000-8000-0000000e2e00', method: 'GET' } },
}

/** An organization whose name is too long for a phone, to follow up for a missed call. */
const anOrganizationToFollowUpWithALongName = {
  id: '0190a1c0-0000-7000-8000-0000000e2e01',
  name: A_LONG_NAME,
  reason: 'missedCall',
  quietDays: null,
  lastExchange: null,
  missedCallAt: '2026-11-02T09:00:00.000Z',
  _links: {
    organization: { href: '/api/organizations/0190a1c0-0000-7000-8000-0000000e2e01', method: 'GET' },
  },
}

const A_LONG_OPPORTUNITY_NAME = 'Refonte complète du système d’information des usines européennes du groupe'

/** An opportunity asleep for three weeks, in the shape the API lists it, its name and its organization's too long. */
const aSleepingOpportunityWithALongName = {
  id: '0190a1c0-0000-7000-8000-0000000e2e02',
  name: A_LONG_OPPORTUNITY_NAME,
  organization: { id: '0190a1c0-0000-7000-8000-0000000e2e01', name: A_LONG_NAME },
  stage: 'clientInterviews',
  daysAsleep: 21,
  _links: { self: { href: '/api/opportunities/0190a1c0-0000-7000-8000-0000000e2e02', method: 'GET' } },
}

/**
 * The names « Aujourd’hui » lists are too long for a phone, whatever the local data say: what is to process, with one
 * more contact to attach, the exchanges of my day, one organization to follow up and one sleeping opportunity.
 */
async function myDayWithLongNames(page: Page) {
  await page.route(
    (url) => url.pathname === '/api/me/exchanges-to-process',
    async (route) => {
      const response = await route.fetch()
      const toProcess = await response.json()
      await route.fulfill({
        response,
        json: {
          ...toProcess,
          items: toProcess.items.map(withLongNames),
          contactsToAttach: [...toProcess.contactsToAttach, aContactToAttachWithALongName],
        },
      })
    },
  )
  await page.route(
    (url) => url.pathname === '/api/me/day',
    async (route) => {
      const response = await route.fetch()
      const myDay = await response.json()
      await route.fulfill({
        response,
        json: { ...myDay, today: myDay.today.map(withLongNames), next: myDay.next.map(withLongNames) },
      })
    },
  )
  await page.route(
    (url) => url.pathname === '/api/me/organizations-to-follow-up',
    async (route) => {
      const response = await route.fetch()
      const whoToFollowUp = await response.json()
      await route.fulfill({
        response,
        json: { ...whoToFollowUp, items: [anOrganizationToFollowUpWithALongName] },
      })
    },
  )
  await page.route(
    (url) => url.pathname === '/api/me/sleeping-opportunities',
    async (route) => {
      const response = await route.fetch()
      const sleeping = await response.json()
      await route.fulfill({ response, json: { ...sleeping, items: [aSleepingOpportunityWithALongName] } })
    },
  )
}

/** « À traiter » shows its five most urgent lines: past them, « Voir tout » unfolds the rest, the contact at its end. */
async function unfoldWhatIsToProcess(page: Page) {
  const seeAll = page.getByRole('button', { name: /^Voir tout/ })
  await expect(page.getByRole('list', { name: 'À traiter' })).toBeVisible()
  if (await seeAll.isVisible()) await seeAll.click()
}

test('on a phone, the dashboard fits the width of the screen, whatever the names listed', async ({
  page,
}) => {
  await myDayWithLongNames(page)
  await openSignedIn(page)
  await unfoldWhatIsToProcess(page)

  await expect(page.getByText(A_LONG_EMAIL)).toBeVisible()
  await expect(page.getByRole('link', { name: A_LONG_NAME })).toBeVisible()
  await expect(page.getByRole('link', { name: A_LONG_OPPORTUNITY_NAME })).toBeVisible()
  expect(await widthBeyondTheScreen(page)).toBeLessThanOrEqual(0)
})

test('on a phone, the list of the organizations fits the width of the screen, whatever their names', async ({
  page,
}) => {
  await organizationsWithALongName(page)
  await openSignedIn(page, '/organizations')

  await expect(page.getByText(A_LONG_NAME).first()).toBeVisible()
  expect(await widthBeyondTheScreen(page)).toBeLessThanOrEqual(0)
})

const A_COMPUTER = { width: 1280, height: 720 }
const A_SHORT_NAME = 'Salon'

/** A draft campaign, in the shape the api lists it, with the name the test needs. The list shows drafts by default. */
const aDraftCampaign = (id: string, name: string) => ({
  id,
  name,
  channel: 'email',
  tags: ['#ESN'],
  targetedTags: ['#ESN', '#EMAIL'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'draft',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 0, dismissed: 0 },
  targeted: 2,
  startedAt: null,
  stoppedAt: null,
  endedAt: null,
  dailyCap: null,
  processedToday: null,
  _links: { self: { href: `/api/campaigns/${id}`, method: 'GET' } },
})

/** The campaigns listed are one with a name too long for a phone and one with a short name, whatever the local data say. */
async function campaignsWithALongName(page: Page) {
  await page.route(
    (url) => url.pathname === '/api/campaigns',
    async (route) => {
      const response = await route.fetch()
      const list = await response.json()
      await route.fulfill({
        response,
        json: {
          ...list,
          items: [
            aDraftCampaign('0190a1c0-0000-7000-8000-0000000e2ec0', A_LONG_NAME),
            aDraftCampaign('0190a1c0-0000-7000-8000-0000000e2ec1', A_SHORT_NAME),
          ],
        },
      })
    },
  )
}

/** Where the status of the campaign listed under that name starts, across the screen. */
async function whereItsStatusStarts(page: Page, name: string) {
  const row = page
    .getByRole('main')
    .getByRole('row')
    .filter({ has: page.getByRole('link', { name, exact: true }) })
  const box = await row.getByRole('cell').nth(1).boundingBox()
  if (!box) throw new Error(`the status of ${name} is not on the screen`)
  return box.x
}

test('on a phone, the list of the campaigns fits the width of the screen, whatever their names', async ({
  page,
}) => {
  await campaignsWithALongName(page)
  await openSignedIn(page, '/campaigns')
  const theLongName = page.getByRole('link', { name: A_LONG_NAME })

  await expect(theLongName).toBeVisible()
  expect(await widthBeyondTheScreen(page)).toBeLessThanOrEqual(0)

  await test.step('on a computer, a long name is cut and the columns stay in line', async () => {
    await page.setViewportSize(A_COMPUTER)

    await expect.poll(() => widthCutOff(theLongName), 'the long name cut').toBeGreaterThan(0)
    expect(await whereItsStatusStarts(page, A_LONG_NAME)).toBe(await whereItsStatusStarts(page, A_SHORT_NAME))
  })
})

type ContactListed = { contactDetails: object; organizations: object[] }

/**
 * Each contact listed has a name too long for a phone, whatever the local data say. The first one is read masked and
 * works for no organization. Each of the others has a phone number, and works for organizations whose names are too
 * long for a phone.
 */
async function longNamedContacts(page: Page) {
  await page.route(
    (url) => url.pathname === '/api/contacts',
    async (route) => {
      const response = await route.fetch()
      const slice = await response.json()
      const [first, ...others]: ContactListed[] = slice.items
      await route.fulfill({
        response,
        json: {
          ...slice,
          items: [
            { ...first, name: A_LONG_PERSON_NAME, masked: true, organizations: [] },
            ...others.map((contact) => ({
              ...contact,
              name: A_LONG_PERSON_NAME,
              masked: false,
              contactDetails: { ...contact.contactDetails, phoneNumber: '+33 6 12 00 00 00' },
              organizations: contact.organizations.map((organization) => ({
                ...organization,
                name: A_LONG_NAME,
              })),
            })),
          ],
        },
      })
    },
  )
}

/** Whether the middle of an element's height falls within the height of another, which it then stands beside. */
async function beside(element: Locator, other: Locator) {
  const [box, otherBox] = [await element.boundingBox(), await other.boundingBox()]
  if (!box || !otherBox) throw new Error(`${element} or ${other} is not on the screen`)
  const middle = box.y + box.height / 2
  return otherBox.y <= middle && middle <= otherBox.y + otherBox.height
}

async function below(element: Locator, other: Locator) {
  const [box, otherBox] = [await element.boundingBox(), await other.boundingBox()]
  if (!box || !otherBox) throw new Error(`${element} or ${other} is not on the screen`)
  return box.y >= otherBox.y + otherBox.height
}

function widthCutOff(element: Locator) {
  return element.evaluate((cut) => cut.scrollWidth - cut.clientWidth)
}

function widthBeyondItsFrame(table: Locator) {
  return widthCutOff(table.locator('..'))
}

async function theContactsOnAPhone(page: Page) {
  await page.setViewportSize(A_NARROW_PHONE)
  await longNamedContacts(page)
  await openSignedIn(page, '/contacts')
  return page.getByRole('main').getByRole('table')
}

const THE_LONG_NAME = { name: `${A_LONG_PERSON_NAME.firstName} ${A_LONG_PERSON_NAME.lastName}`, exact: true }

test('on a phone, each contact fits the width of the screen, its whole name beside its call button', async ({
  page,
}) => {
  const contacts = await theContactsOnAPhone(page)
  const aContact = contacts.getByRole('row').filter({ hasText: A_LONG_NAME }).first()

  await expect(aContact).toBeVisible()
  expect(await widthBeyondItsFrame(contacts), 'the list does not scroll sideways').toBeLessThanOrEqual(0)
  expect(await widthBeyondTheScreen(page)).toBeLessThanOrEqual(0)
  const callButton = aContact.getByRole('link', { name: /^Appeler/ })
  await expect(callButton).toBeInViewport()
  expect(
    await beside(callButton, aContact.getByRole('cell').first()),
    'the call button beside the contact',
  ).toBe(true)
  expect(
    await widthCutOff(aContact.getByRole('link', THE_LONG_NAME)),
    'the whole name shown',
  ).toBeLessThanOrEqual(0)
  expect(
    await below(aContact.getByRole('cell').nth(2), aContact.getByRole('cell').first()),
    'the last exchange under the contact',
  ).toBe(true)

  await test.step('its preview floats above the tab bar', async () => {
    await aContact.dispatchEvent('click')
    const preview = page.getByRole('complementary', { name: /^Aperçu/ })
    await expect(preview).toBeVisible()
    const [previewBox, tabBarBox] = [
      await preview.boundingBox(),
      await page.getByRole('navigation', { name: 'Onglets' }).boundingBox(),
    ]
    if (!previewBox || !tabBarBox) throw new Error('the preview or the tab bar is not on the screen')
    expect(previewBox.y + previewBox.height).toBeLessThanOrEqual(tabBarBox.y)
  })
})

test('on a phone, a contact read masked shows « Données masquées » beside its whole name, and no empty line', async ({
  page,
}) => {
  const contacts = await theContactsOnAPhone(page)
  const aMaskedContact = contacts.getByRole('row').filter({ hasText: 'Données masquées' })
  const masked = aMaskedContact.getByText('Données masquées')

  await expect(masked).toBeInViewport()
  expect(
    await beside(masked, aMaskedContact.getByRole('cell').first()),
    '« Données masquées » beside the contact',
  ).toBe(true)
  expect(
    await widthCutOff(aMaskedContact.getByRole('link', THE_LONG_NAME)),
    'the whole name shown',
  ).toBeLessThanOrEqual(0)
  await expect(
    aMaskedContact.getByRole('cell', { includeHidden: true }).nth(1),
    'no line for no organization',
  ).toHaveCSS('display', 'none')
})

const A_BOOKING_CODE = 'e2e-phone-rows'

/**
 * A public page on the journey browser's clock, UTC: its first day has slots at 9h00, 9h15 and 9h30, its second day
 * only at 9h30.
 */
const aPublicPageWithTwoDaysApart = {
  open: true,
  slotMinutes: 15,
  host: { firstName: 'Camille', lastName: 'Martin', organization: 'SOLEAN IT' },
  channels: ['call'],
  timeZone: 'UTC',
  days: [
    {
      day: '2099-03-02',
      slots: ['09:00', '09:15', '09:30'].map((time) => ({ start: `2099-03-02T${time}:00Z`, taken: false })),
    },
    { day: '2099-03-03', slots: [{ start: '2099-03-03T09:30:00Z', taken: false }] },
  ],
}

test('on a phone, the public booking page keeps an hour on the same row from one day to the next', async ({
  page,
}) => {
  await page.route(
    (url) => url.pathname === `/api/booking-pages/${A_BOOKING_CODE}`,
    (route) => route.fulfill({ json: aPublicPageWithTwoDaysApart }),
  )
  await page.goto(`/booking/${A_BOOKING_CODE}`)
  const atHalfPastNine = page.getByRole('button', { name: /9h30/ })
  await expect(atHalfPastNine).toHaveCount(2)

  const [first, second] = [
    await atHalfPastNine.first().boundingBox(),
    await atHalfPastNine.last().boundingBox(),
  ]
  if (!first || !second) throw new Error('a slot at 9h30 is not on the screen')
  expect(second.y).toBe(first.y)
})

/** A phone's slot is a thumb's target, 2.75rem; the column's gap between two cells is 0.5rem. */
const A_SLOT_ON_A_PHONE = 44
const A_GAP_BETWEEN_CELLS = 8

/** A public page whose only day has slots at 9h00 and 9h15, then at 10h30, after an hour without any. */
const aPublicPageWithTwoWindows = {
  ...aPublicPageWithTwoDaysApart,
  days: [
    {
      day: '2099-03-02',
      slots: ['09:00', '09:15', '10:30'].map((time) => ({ start: `2099-03-02T${time}:00Z`, taken: false })),
    },
  ],
}

test('on a phone, the public booking page leaves half a slot between two hours that do not touch', async ({
  page,
}) => {
  await page.route(
    (url) => url.pathname === `/api/booking-pages/${A_BOOKING_CODE}`,
    (route) => route.fulfill({ json: aPublicPageWithTwoWindows }),
  )
  await page.goto(`/booking/${A_BOOKING_CODE}`)
  const [before, after] = [
    page.getByRole('button', { name: /9h15/ }),
    page.getByRole('button', { name: /10h30/ }),
  ]
  await expect(after).toBeVisible()

  const [beforeBox, afterBox] = [await before.boundingBox(), await after.boundingBox()]
  if (!beforeBox || !afterBox) throw new Error('a slot around the gap is not on the screen')
  expect(afterBox.y - beforeBox.y).toBe(A_SLOT_ON_A_PHONE + A_GAP_BETWEEN_CELLS + A_SLOT_ON_A_PHONE / 2)
})
