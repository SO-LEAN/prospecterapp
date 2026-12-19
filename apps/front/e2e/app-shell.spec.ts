import type { Locator, Page, Response } from '@playwright/test'
import { expect, test } from './fixtures'
import { signInOncePerFile, signInOnTheSignInScreen } from './sign-in'

/** The smallest target a thumb hits without aiming. */
const A_THUMB = 44
/** The widest a page's content goes, so that a line still reads on a very large screen. */
const WIDEST_CONTENT = 1600
/** The reading width a creation form keeps (`max-w-3xl`). */
const READING_WIDTH = 768
/** The margin a phone leaves on each side of the page. */
const PHONE_MARGIN = 16
/** A week whose weekend and public holiday make columns of every width. */
const CHRISTMAS_WEEK = '2026-12-21'
const DAYS_IN_A_WEEK = 7
/** How far two edges meant to line up may stray from each other. */
const ONE_PIXEL = 1
/**
 * A scrollbar that takes no room, as a phone's or a Mac's floats over the page. Without it, the journeys' browser hides
 * the scrollbar but keeps its room, like the classic scrollbar Chrome shows on Linux or Windows.
 */
const AN_OVERLAY_SCROLLBAR = '::-webkit-scrollbar { width: 0 }'

type Edges = { left: number; right: number }
/** A day's column of hours, with its edges and the edges of its header and whole-day band. */
type DayEdges = { day: string; header: Edges; wholeDay: Edges; column: Edges }

const scrollbarWidthOf = (scrolled: Locator) =>
  scrolled.evaluate((element: HTMLElement) => element.offsetWidth - element.clientWidth)

/** The day's header is its button's box. Its whole-day band is the box at the same place in the next row. */
const edgesOfTheDays = (page: Page): Promise<DayEdges[]> =>
  page.locator('[data-hours]').evaluateAll((columns) =>
    columns.map((column) => {
      const day = column.getAttribute('aria-label') ?? ''
      const header = [...document.querySelectorAll('button')].find(
        (button) => button.getAttribute('aria-label') === day,
      )?.parentElement
      const row = header?.parentElement
      const wholeDay =
        row?.nextElementSibling?.children[[...(row?.children ?? [])].indexOf(header as Element)]
      const edgesOf = (element: Element | null | undefined) => {
        const box = element?.getBoundingClientRect()
        return { left: box?.left ?? Number.NaN, right: box?.right ?? Number.NaN }
      }
      return { day, header: edgesOf(header), wholeDay: edgesOf(wholeDay), column: edgesOf(column) }
    }),
  )

/** With the room the journeys' browser keeps for the hours' scrollbar, then with an overlay scrollbar. */
async function expectEachDayOverItsColumnWithAndWithoutRoom(page: Page, view: string) {
  const hours = page.locator('[data-hours]').first().locator('xpath=../..')
  expect(await scrollbarWidthOf(hours), `${view}: the hours keep room for a scrollbar`).toBeGreaterThan(0)
  expectEachDayOverItsColumn(await edgesOfTheDays(page), `${view}, with a scrollbar`)

  const overlay = await page.addStyleTag({ content: AN_OVERLAY_SCROLLBAR })
  expect(await scrollbarWidthOf(hours), `${view}: the hours’ scrollbar takes no room`).toBe(0)
  expectEachDayOverItsColumn(await edgesOfTheDays(page), `${view}, with a scrollbar taking no room`)
  await overlay.evaluate((style: Element) => style.remove())
}

function expectEachDayOverItsColumn(days: DayEdges[], how: string) {
  for (const { day, column, ...above } of days) {
    for (const [what, edges] of Object.entries(above)) {
      expect(Math.abs(edges.left - column.left), `${how}, ${day}, ${what}: left edge`).toBeLessThanOrEqual(
        ONE_PIXEL,
      )
      expect(Math.abs(edges.right - column.right), `${how}, ${day}, ${what}: right edge`).toBeLessThanOrEqual(
        ONE_PIXEL,
      )
    }
  }
}

/** A name longer than the top bar's room on a computer. */
const A_NAME_TOO_LONG_FOR_THE_TOP_BAR =
  'Compagnie Générale des Établissements Michelin et de leurs Filiales Européennes, Africaines et Américaines'

/** The pattern of an organization's address in the API. */
const AN_ORGANIZATION = new URLPattern({ pathname: '/api/organizations/:id' })

/**
 * Takes every listed organization's last exchange and tags away, whatever the local data hold, so its last-exchange
 * cell and its tag list are empty.
 */
async function organizationsWithoutAnExchangeOrATag(page: Page) {
  await page.route(new URLPattern({ pathname: '/api/organizations' }), async (route) => {
    const response = await route.fetch()
    const slice = await response.json()
    await route.fulfill({
      response,
      json: {
        ...slice,
        items: slice.items.map((organization: { followUp?: object }) => ({
          ...organization,
          followUp: { ...organization.followUp, lastExchange: null },
          tags: { own: [], automatic: [] },
        })),
      },
    })
  })
}

/** Gives every organization's card this long name, whatever the local data hold. */
async function organizationsWithANameTooLong(page: Page) {
  await page.route(AN_ORGANIZATION, async (route) => {
    const response = await route.fetch()
    await route.fulfill({
      response,
      json: { ...(await response.json()), name: A_NAME_TOO_LONG_FOR_THE_TOP_BAR },
    })
  })
}

const widthCutOff = (element: Locator) => element.evaluate((cut) => cut.scrollWidth - cut.clientWidth)

const widthOf = async (element: Locator) => (await element.boundingBox())?.width

/**
 * The targets a thumb misses, measured in one pass on the page: a target that leaves the page between two measures
 * would otherwise have no box.
 */
const targetsSmallerThanAThumb = (targets: Locator) =>
  targets.evaluateAll(
    (elements, thumb) =>
      elements
        .filter((element) => element.checkVisibility({ visibilityProperty: true }))
        .map((element) => ({
          name: element.getAttribute('aria-label') ?? element.textContent,
          box: element.getBoundingClientRect(),
        }))
        .filter(({ box }) => box.width > 0 && box.height > 0 && box.height < thumb)
        .map(({ name }) => name),
    A_THUMB,
  )

const ACCOUNT_LOGO_HEIGHT = 32
/** A computer's screen, where the organizations' table shares the width with its reading pane. */
const A_COMPUTER_BESIDE_THE_PANE = { width: 1600, height: 900 }
/** The order whose label is the longest: « Dernier échange, le plus récent d’abord ». */
const THE_LONGEST_ORDERS_NAME = 'lastExchangeDescending'
const A_PHONE = { width: 390, height: 844 }
/**
 * The organizations to follow up, which the list reads beside its rows. Their « À relancer » flags change the rows'
 * layout once that answer arrives.
 */
const WHO_TO_FOLLOW_UP = '**/api/me/organizations-to-follow-up?**'
const A_LARGE_SCREEN = { width: 1920, height: 1080 }

/**
 * Waits until the table flags « À relancer » on each of its organizations that the answer lists to follow up. Each row's
 * name links to its organization.
 */
async function untilEachRowToFollowUpShowsItsFlag(table: Locator, whoToFollowUp: Response) {
  const { items } = (await whoToFollowUp.json()) as { items: { id: string }[] }
  const rowsToFollowUp = await table.locator('tbody td:first-child a').evaluateAll(
    (links, ids) =>
      links.filter((link) => ids.some((id) => link.getAttribute('href')?.endsWith(`/${id}`))).length,
    items.map(({ id }) => id),
  )
  await expect(table.getByText('À relancer', { exact: true })).toHaveCount(rowsToFollowUp)
}

const openSignedIn = signInOncePerFile()

/** A test may end while a route still rewrites an answer the page asked for: the route finishes first. */
test.afterEach(async ({ page }) => {
  await page.unrouteAll({ behavior: 'wait' })
})

/**
 * Each screen of the organizations has its own test, and so its own time. On the merge queue's stack, a page loads in
 * four to five seconds: one test cannot measure every screen within its time.
 */
test('signed in on a large screen, the shell keeps my account’s logo and spreads the organizations’ table and its reading pane to the widest content', async ({
  page,
}) => {
  await page.setViewportSize(A_LARGE_SCREEN)
  await organizationsWithANameTooLong(page)
  await openSignedIn(page, '/organizations')

  const sidebarLogo = page.getByRole('complementary').locator('a[href="/"]').first().locator(':scope > *')
  await expect(sidebarLogo).toHaveCSS('height', `${ACCOUNT_LOGO_HEIGHT}px`)
  await expect(page.getByRole('navigation', { name: 'Onglets' })).toBeHidden()
  const table = page.getByRole('table')
  const readingPane = page.getByRole('complementary', { name: /^Aperçu/ })
  await expect(table).toBeVisible()
  await expect(readingPane).toBeVisible()
  const fromTheListToThePane = async () => {
    const [list, pane] = [await table.boundingBox(), await readingPane.boundingBox()]
    return list && pane ? pane.x + pane.width - list.x : undefined
  }
  await expect.poll(fromTheListToThePane, 'from the list to the pane').toBe(WIDEST_CONTENT)
})

test('on a computer, the organizations’ table fits beside its reading pane, its order and filter on one line', async ({
  page,
}) => {
  await page.setViewportSize(A_COMPUTER_BESIDE_THE_PANE)
  await organizationsWithANameTooLong(page)
  const theOrganizationsToFollowUp = page.waitForResponse(WHO_TO_FOLLOW_UP)
  await openSignedIn(page, `/organizations?order=${THE_LONGEST_ORDERS_NAME}`)
  const table = page.getByRole('table')
  const readingPane = page.getByRole('complementary', { name: /^Aperçu/ })
  await expect(readingPane).toBeVisible()
  await untilEachRowToFollowUpShowsItsFlag(table, await theOrganizationsToFollowUp)
  const firstRow = table.getByRole('row').nth(1)
  const [frame, pane, row, preview] = await Promise.all([
    table.boundingBox(),
    readingPane.boundingBox(),
    firstRow.boundingBox(),
    firstRow.getByRole('button', { name: /^Aperçu/ }).boundingBox(),
  ])
  if (!frame || !pane || !row || !preview)
    throw new Error('The table, its first row or the pane is not on the screen.')
  expect(frame.x + frame.width, 'the table left of the pane').toBeLessThanOrEqual(pane.x)
  expect(preview.x + preview.width, 'the preview button inside the table').toBeLessThanOrEqual(
    frame.x + frame.width,
  )
  expect(row.height, 'a row of 44 px').toBeLessThanOrEqual(A_THUMB + ONE_PIXEL)

  const [order, filter] = await Promise.all([
    page.getByRole('combobox', { name: 'Trier' }).boundingBox(),
    page.getByRole('button', { name: 'Sans prochaine étape' }).boundingBox(),
  ])
  if (!order || !filter) throw new Error('The order or the filter is not on the screen.')
  expect(Math.abs(order.y - filter.y), 'the order and the filter on one line').toBeLessThanOrEqual(ONE_PIXEL)
})

test('on a computer, an organization without an exchange or a tag keeps each value under its column', async ({
  page,
}) => {
  await page.setViewportSize(A_COMPUTER_BESIDE_THE_PANE)
  await organizationsWithANameTooLong(page)
  await organizationsWithoutAnExchangeOrATag(page)
  await openSignedIn(page, '/organizations')
  const table = page.getByRole('table')
  await expect(table.getByRole('row').nth(1)).toBeVisible()
  const cellsAwayFromTheirHeader = await table.evaluate((element, onePixel) => {
    const leftOf = (cell: Element) => cell.getBoundingClientRect().left
    const shown = (cells: Element[]) => cells.filter((cell) => cell.checkVisibility())
    const [header, ...rows] = [...element.querySelectorAll('tr')]
    const headers = shown([...(header?.children ?? [])]).map(leftOf)
    return rows.flatMap((row, index) => {
      const cells = shown([...row.children]).map(leftOf)
      const away =
        cells.length !== headers.length ||
        cells.some((left, column) => Math.abs(left - (headers[column] ?? Number.NaN)) > onePixel)
      return away ? [`row ${index + 1}`] : []
    })
  }, ONE_PIXEL)
  expect(cellsAwayFromTheirHeader, 'the rows whose cells stray from their headers').toEqual([])
})

test('an organization’s card stops at the widest content, and its top bar keeps a long name on the list’s line, then « ‹ Organisations » on a phone', async ({
  page,
}) => {
  await page.setViewportSize({ width: 2560, height: 1440 })
  await organizationsWithANameTooLong(page)
  await openSignedIn(page, '/organizations')
  const content = page.getByRole('main').locator(':scope > *')
  const breadcrumb = page.getByRole('navigation', { name: "Fil d'Ariane" })
  const theListInTheBreadcrumb = breadcrumb.getByRole('link', { name: 'Organisations' })
  const theCardsLongName = breadcrumb.getByText(A_NAME_TOO_LONG_FOR_THE_TOP_BAR)

  await test.step('on a very large screen, an organization’s card stops at the widest content, centred', async () => {
    await page.getByRole('table').getByRole('link').first().click()
    await expect(page).toHaveURL(/\/organizations\/[^/]+$/)
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    await expect.poll(() => widthOf(content), 'the card').toBe(WIDEST_CONTENT)
    const main = await page.getByRole('main').boundingBox()
    const card = await content.boundingBox()
    if (!main || !card) throw new Error('The page shows no content.')
    expect(card.x - main.x, 'as much room on the left as on the right').toBeCloseTo(
      main.x + main.width - (card.x + card.width),
      0,
    )
  })

  await test.step('on a computer, the card’s breadcrumb keeps a long name on the list’s line, cut', async () => {
    await page.setViewportSize({ width: 1280, height: 720 })
    await expect(theCardsLongName).toBeVisible()
    await expect.poll(() => widthCutOff(theCardsLongName), 'the name cut').toBeGreaterThan(0)
    const [list, name] = [await theListInTheBreadcrumb.boundingBox(), await theCardsLongName.boundingBox()]
    if (!list || !name) throw new Error('The breadcrumb shows no list or no name.')
    expect(Math.abs(name.y - list.y), 'the name on the list’s line').toBeLessThanOrEqual(ONE_PIXEL)
    expect(name.height, 'one line').toBeLessThanOrEqual(list.height + ONE_PIXEL)
  })

  await test.step('on a phone, a card’s top bar keeps « ‹ Organisations », which leads to the list', async () => {
    await page.setViewportSize(A_PHONE)
    await expect(theListInTheBreadcrumb).toBeVisible()
    await expect(theCardsLongName, 'the card’s header names it').toBeHidden()
    await theListInTheBreadcrumb.click()
    await expect(page).toHaveURL(/\/organizations(\?.*)?$/)
  })
})

test('« Nouvelle organisation » keeps its reading width', async ({ page }) => {
  await page.setViewportSize({ width: 1280, height: 720 })
  await openSignedIn(page, '/organizations')
  await page.getByRole('link', { name: 'Nouvelle organisation' }).click()
  const form = page.getByRole('main').locator('form').first()
  await expect(form).toBeVisible()
  await expect.poll(() => widthOf(form), 'the form').toBe(READING_WIDTH)
})

test('signed in on a phone, the shell keeps my account’s logo, each tab under a thumb and the phone’s margins', async ({
  page,
}) => {
  await page.setViewportSize(A_PHONE)
  await openSignedIn(page)
  await expect(page.getByRole('heading', { name: /Bonjour/ })).toBeVisible()
  const mobileHeaderLogo = page.getByRole('banner').locator(':scope > span, :scope > svg')
  await expect(mobileHeaderLogo).toHaveCSS('height', `${ACCOUNT_LOGO_HEIGHT}px`)

  const tabBar = page.getByRole('navigation', { name: 'Onglets' })
  await expect(tabBar, 'the tab bar takes the sidebar’s place').toBeVisible()
  await expect(page.getByRole('complementary')).toBeHidden()
  await expect(
    page.getByRole('banner').getByRole('button', { name: 'Nouveau' }),
    '« + » replaces it',
  ).toBeHidden()
  const tabBarHeight = (await tabBar.boundingBox())?.height ?? Number.POSITIVE_INFINITY
  const roomAtThePageFoot = await page
    .getByRole('main')
    .evaluate((main) => Number.parseFloat(getComputedStyle(main).paddingBottom))
  expect(roomAtThePageFoot, 'the page leaves room for the tab bar').toBeGreaterThanOrEqual(tabBarHeight)
  await expect(page.locator('meta[name=viewport]')).toHaveAttribute('content', /viewport-fit=cover/)
  const thePage = await page.getByRole('main').locator(':scope > *').boundingBox()
  expect(thePage?.x, 'the page keeps its margin on the left').toBe(PHONE_MARGIN)
  expect(thePage?.width, 'and on the right').toBe(A_PHONE.width - 2 * PHONE_MARGIN)
  await expect
    .poll(() => targetsSmallerThanAThumb(tabBar.locator('a, button')), 'the tabs a thumb misses')
    .toEqual([])
  await expect(
    page.getByRole('main').getByRole('link', { name: 'Ouvrir la carte' }),
    'the dashboard’s buttons, once it has answered',
  ).toBeVisible()
  await expect
    .poll(
      () => targetsSmallerThanAThumb(page.getByRole('main').locator('[data-slot="button"]')),
      'the page’s buttons a thumb misses',
    )
    .toEqual([])
})

test('on a large screen, the calendar’s header and whole-day band keep each day over its column of hours', async ({
  page,
}) => {
  await signInOnTheSignInScreen(page)
  await page.setViewportSize(A_LARGE_SCREEN)
  const columns = page.locator('[data-hours]')
  await page.goto(`/calendar?view=week&date=${CHRISTMAS_WEEK}`)
  await expect(columns).toHaveCount(DAYS_IN_A_WEEK)
  await expectEachDayOverItsColumnWithAndWithoutRoom(page, 'week')

  await page.getByRole('button', { name: /^samedi 26 décembre 2026/ }).click()
  await expect(columns).toHaveCount(1)
  await expectEachDayOverItsColumnWithAndWithoutRoom(page, 'day')
})

const AN_ENDED_CALL_ID = '0190a1c0-0000-7000-8000-0000000e2e01'
const A_LATE_TO_DO_ID = '0190a1c0-0000-7000-8000-0000000e2e02'
const A_TO_DO_OF_TODAY_ID = '0190a1c0-0000-7000-8000-0000000e2e03'
const AN_ENDED_MEETING_ID = '0190a1c0-0000-7000-8000-0000000e2e04'
const A_CONTACT_TO_ATTACH_ID = '0190a1c0-0000-7000-8000-0000000e2e05'
const ANOTHER_CONTACT_TO_ATTACH_ID = '0190a1c0-0000-7000-8000-0000000e2e06'
const A_CONTACT_ERASED_TOMORROW_ID = '0190a1c0-0000-7000-8000-0000000e2e07'
/**
 * The moment the browser reads once signed in, so that the contacts to attach show the days left the journey chose.
 * It comes before the real one, so the tokens issued at sign-in stay valid.
 */
const THE_MOMENT_OF_WHAT_IS_TO_PROCESS = '2026-01-05T08:00:00.000Z'
/**
 * Three erasures: tomorrow, in 19 days and in 120 days. Their days left use different digits, and the first has one
 * digit and a singular. A pill as wide as its text would make each one wider or narrower. A contact whose next meeting
 * is months away waits more than a hundred days.
 */
const TOMORROW = '2026-01-06T08:00:00.000Z'
const IN_19_DAYS = '2026-01-24T08:00:00.000Z'
const IN_120_DAYS = '2026-05-05T08:00:00.000Z'

const link = (href: string, method = 'GET') => ({ href, method })

/** An exchange whose end has passed, still to process, which offers its gestures. The journey presses none of them. */
const anEndedExchange = (id: string, channel: string, gestures: Record<string, ReturnType<typeof link>>) => ({
  exchange: {
    id,
    channel,
    direction: 'outbound',
    occurredAt: '2026-01-05T09:00:00.000Z',
    status: 'planned',
    durationInMinutes: 30,
    textFlagged: false,
    textToRedact: false,
    toRedact: false,
    organizationIds: [],
    attachmentCount: 0,
    contactToAttach: false,
    bookedByLink: false,
    createdByAnAI: false,
    _links: { self: link(`/api/exchanges/${id}`), ...gestures },
  },
  interlocutor: { kind: 'organization', id, name: 'Babbage & Co', presence: 'present' },
})

/** A call that offers each gesture. */
const anEndedCall = anEndedExchange(AN_ENDED_CALL_ID, 'call', {
  markDone: link(`/api/exchanges/${AN_ENDED_CALL_ID}/done`, 'POST'),
  move: link(`/api/exchanges/${AN_ENDED_CALL_ID}/moment`, 'PATCH'),
  markMissed: link(`/api/exchanges/${AN_ENDED_CALL_ID}/missed`, 'POST'),
  cancel: link(`/api/exchanges/${AN_ENDED_CALL_ID}/cancellation`, 'POST'),
})

/** A meeting that offers no « Déplacer », so that its « Manqué » would move left if the gestures did not keep their columns. */
const anEndedMeeting = anEndedExchange(AN_ENDED_MEETING_ID, 'meeting', {
  markDone: link(`/api/exchanges/${AN_ENDED_MEETING_ID}/done`, 'POST'),
  markMissed: link(`/api/exchanges/${AN_ENDED_MEETING_ID}/missed`, 'POST'),
})

/** A contact I hold to attach, erased from `erasableFrom`, which I can attach to the organization its email proposes. */
const aContactToAttach = (id: string, lastName: string, erasableFrom: string) => ({
  id,
  name: { firstName: 'Grace', lastName },
  email: `grace.${lastName.toLowerCase()}@babbage.example`,
  lastMeetingAt: '2026-01-02T09:00:00.000Z',
  erasableFrom,
  _links: {
    self: link(`/api/contacts/${id}`),
    proposedOrganization: link(`/api/contacts/${id}/proposed-organization`),
  },
})

/** A to-do that offers « Fait », « Reporter » and « Supprimer ». The journey presses none of them. */
const aToDo = (id: string, text: string, dueOn: string, daysOverdue: number) => ({
  toDo: {
    id,
    text,
    dueOn,
    dueAt: '09:00',
    doneAt: null,
    heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' } },
    contact: null,
    _links: {
      self: link(`/api/to-dos/${id}`),
      tickOff: link(`/api/to-dos/${id}/done`, 'POST'),
      revise: link(`/api/to-dos/${id}`, 'PATCH'),
      erase: link(`/api/to-dos/${id}`, 'DELETE'),
    },
  },
  daysOverdue,
})

/**
 * « À traiter » holds a late to-do, a to-do of today, an ended call, an ended meeting and three contacts to attach,
 * whatever the local data say.
 */
async function eachKindOfLineToProcess(page: Page) {
  await page.route(new URLPattern({ pathname: '/api/me/exchanges-to-process' }), async (route) => {
    const response = await route.fetch()
    await route.fulfill({
      response,
      json: {
        ...(await response.json()),
        items: [anEndedCall, anEndedMeeting],
        toDos: [
          aToDo(A_LATE_TO_DO_ID, 'Rappeler Babbage & Co', '2026-01-02', 3),
          aToDo(A_TO_DO_OF_TODAY_ID, 'Préparer un chiffrage pour Babbage & Co', '2026-01-05', 0),
        ],
        contactsToAttach: [
          aContactToAttach(A_CONTACT_TO_ATTACH_ID, 'Hopper', IN_19_DAYS),
          aContactToAttach(ANOTHER_CONTACT_TO_ATTACH_ID, 'Murray', IN_120_DAYS),
          aContactToAttach(A_CONTACT_ERASED_TOMORROW_ID, 'Brewster', TOMORROW),
        ],
      },
    })
  })
}

type Box = { left: number; right: number; top: number; bottom: number }

/**
 * The box of each line's parts, in the order « À traiter » lists them: its tile, pill or avatar, its moment, its title,
 * its gestures, then each gesture. A part the line does not show has no box.
 */
const partsOfWhatIsToProcess = (list: Locator) =>
  list.locator(':scope > li').evaluateAll((lines) =>
    lines.map((line) => {
      const boxOf = (selector: string): Box | undefined => {
        const box = line.querySelector(selector)?.getBoundingClientRect()
        return box && { left: box.left, right: box.right, top: box.top, bottom: box.bottom }
      }
      const gestures = line.querySelector('[data-slot=line-gestures]')
      const theLine = gestures?.parentElement
      return {
        end: theLine
          ? theLine.getBoundingClientRect().right - Number.parseFloat(getComputedStyle(theLine).paddingRight)
          : Number.NaN,
        text: gestures?.previousElementSibling?.getBoundingClientRect().right ?? Number.NaN,
        textWidth: gestures?.previousElementSibling?.getBoundingClientRect().width ?? Number.NaN,
        lead: boxOf('[role=img], [type=checkbox], [data-slot=line-avatar]'),
        day: boxOf('time'),
        title: boxOf('[data-slot=line-title]'),
        gestures: boxOf('[data-slot=line-gestures]'),
        firstGesture: boxOf('[data-slot=line-gestures] > :first-child'),
        done: boxOf('[data-column=done] button'),
        move: boxOf('[data-column=move] button'),
        missed: boxOf('[data-column=missed] button'),
        last: boxOf('[data-column=last] button'),
      }
    }),
  )

type Parts = Awaited<ReturnType<typeof partsOfWhatIsToProcess>>

/** Every line shows these parts. */
const PARTS_OF_EVERY_LINE = ['lead', 'day', 'title', 'gestures', 'firstGesture'] as const
/** Only some lines offer these gestures: each one sits on its column on the lines that offer it. */
const GESTURES = ['done', 'move', 'missed', 'last'] as const

function expectOnOneColumn(boxes: (Box | undefined)[], edge: 'left' | 'right', what: string) {
  expect(boxes, `${what} on every line`).not.toContain(undefined)
  const edges = boxes.map((box) => box?.[edge] ?? Number.NaN)
  expect(Math.max(...edges) - Math.min(...edges), `${what} on one column`).toBeLessThanOrEqual(ONE_PIXEL)
}

const shown = (boxes: (Box | undefined)[]) => boxes.filter((box) => box !== undefined)

function expectEachGestureOnItsColumn(lines: Parts) {
  for (const gesture of GESTURES) {
    const offering = shown(lines.map((line) => line[gesture]))
    expect(offering.length, `two lines offer their ${gesture} at least`).toBeGreaterThanOrEqual(2)
    expectOnOneColumn(offering, 'left', `their ${gesture}`)
  }
}

/** The gestures wider than their column, which would push the next columns aside. */
const gesturesWiderThanTheirColumn = (list: Locator) =>
  list
    .locator('[data-column]')
    .evaluateAll((columns) =>
      columns
        .filter((column) => (column.firstElementChild?.scrollWidth ?? 0) > column.clientWidth)
        .map((column) => column.textContent),
    )

/** The days left before a contact's erasure that do not fit their pill: they overflow it, or wrap onto a second line. */
const daysLeftWiderThanTheirPill = (list: Locator) =>
  list
    .locator('[data-urgency]')
    .evaluateAll((pills) =>
      pills
        .filter(
          (pill) =>
            pill.scrollWidth > pill.clientWidth || (pill.firstElementChild?.getClientRects().length ?? 0) > 1,
        )
        .map((pill) => pill.textContent),
    )

/** The room a column leaves beside its widest gesture, by column, across the lines. */
const roomBesideTheWidestGesture = (list: Locator) =>
  list.locator('[data-column]').evaluateAll((columns) => {
    const room: Record<string, number> = {}
    for (const column of columns) {
      const name = column.getAttribute('data-column') ?? ''
      const gesture = column.firstElementChild?.scrollWidth
      if (gesture === undefined) continue
      room[name] = Math.min(room[name] ?? Number.POSITIVE_INFINITY, column.clientWidth - gesture)
    }
    return room
  })

/** What a column may leave beside its widest gesture: less than a key, which shows in the gesture's tooltip. */
const LESS_THAN_A_KEY = 16

/** A screen where « À traiter » sits beside the agenda, too narrow for a line's text beside all its gestures. */
const A_LAPTOP = { width: 1600, height: 1000 }
/** The narrowest a line's text goes before its gestures move below it (`@md:basis-56`). */
const LEGIBLE_TEXT = 224

test('« À traiter » lines up its lines’ parts and gestures in columns, on a large screen and on a phone', async ({
  page,
}) => {
  await eachKindOfLineToProcess(page)
  await page.setViewportSize(A_LARGE_SCREEN)
  await signInOnTheSignInScreen(page)
  await page.clock.setFixedTime(THE_MOMENT_OF_WHAT_IS_TO_PROCESS)
  await page.reload()
  const list = page.getByRole('list', { name: 'À traiter' })
  await page.getByRole('button', { name: 'Voir tout (7)' }).click()
  await expect(list.getByRole('checkbox')).toHaveCount(2)
  await expect(list.getByText(/^(1 jour|19 jours|120 jours)$/)).toHaveCount(3)

  const lines = await partsOfWhatIsToProcess(list)
  expect(
    lines,
    '« À traiter » lists the two to-dos, the call, the meeting and the three contacts',
  ).toHaveLength(7)
  expectOnOneColumn(
    await list.getByRole('button', { name: 'Rattacher' }).evaluateAll((buttons) =>
      buttons.map((button) => {
        const { left, right, top, bottom } = button.getBoundingClientRect()
        return { left, right, top, bottom }
      }),
    ),
    'left',
    'their « Rattacher », whatever the days left,',
  )
  expect(await daysLeftWiderThanTheirPill(list), 'the days left fit their pill').toEqual([])
  expect(await gesturesWiderThanTheirColumn(list), 'each gesture fits its column').toEqual([])
  for (const [column, room] of Object.entries(await roomBesideTheWidestGesture(list)))
    expect(room, `the ${column} column keeps no room for a key`).toBeLessThan(LESS_THAN_A_KEY)
  for (const part of PARTS_OF_EVERY_LINE)
    expectOnOneColumn(
      lines.map((line) => line[part]),
      'left',
      `their ${part}`,
    )
  expectEachGestureOnItsColumn(lines)
  for (const { title, gestures } of lines)
    expect(gestures?.top, 'on a large screen, the gestures sit beside the title').toBeLessThan(
      title?.bottom ?? Number.NEGATIVE_INFINITY,
    )

  await page.setViewportSize(A_LAPTOP)
  const onALaptop = await partsOfWhatIsToProcess(list)
  for (const { textWidth } of onALaptop)
    expect(textWidth, 'on a laptop, the text keeps a legible width').toBeGreaterThanOrEqual(LEGIBLE_TEXT)
  expectOnOneColumn(
    onALaptop.map((line) => line.gestures),
    'right',
    'on a laptop, their gestures, below their text,',
  )
  expectEachGestureOnItsColumn(onALaptop)

  await page.setViewportSize(A_PHONE)
  await expect(list.getByRole('button', { name: 'Déplacer' })).toHaveCount(0)
  const onAPhone = await partsOfWhatIsToProcess(list)
  for (const part of ['lead', 'day', 'title'] as const)
    expectOnOneColumn(
      onAPhone.map((line) => line[part]),
      'left',
      `on a phone, their ${part}`,
    )
  expectOnOneColumn(
    onAPhone.map((line) => line.gestures),
    'right',
    'on a phone, their gestures',
  )
  const doneOnAPhone = shown(onAPhone.map((line) => line.done))
  expect(doneOnAPhone.length, 'on a phone, the exchanges and the to-dos keep « Fait » at hand').toBe(4)
  expectOnOneColumn(doneOnAPhone, 'left', 'on a phone, their « Fait »')
  for (const { title, gestures, end, text } of onAPhone) {
    expect(Math.abs(text - end), 'on a phone, the text takes the line’s width').toBeLessThanOrEqual(ONE_PIXEL)
    expect(gestures?.top, 'on a phone, the gestures go below the title').toBeGreaterThanOrEqual(
      title?.bottom ?? Number.POSITIVE_INFINITY,
    )
    expect(
      Math.abs((gestures?.right ?? Number.NaN) - end),
      'on a phone, the gestures end with the line',
    ).toBeLessThanOrEqual(ONE_PIXEL)
  }
})
