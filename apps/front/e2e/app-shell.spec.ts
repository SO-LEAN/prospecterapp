import type { Locator, Page } from '@playwright/test'
import { expect, test } from './fixtures'
import { signInOnTheSignInScreen } from './sign-in'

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
const AN_ORGANIZATION = (url: URL) => /^\/api\/organizations\/[^/]+$/.test(url.pathname)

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

test('signed in, the shell keeps my account’s logo, takes the screen’s width and keeps a phone’s margins', async ({
  page,
}) => {
  const ACCOUNT_LOGO_HEIGHT = 32
  await signInOnTheSignInScreen(page)

  const sidebarLogo = page.getByRole('complementary').locator('a[href="/"]').first().locator(':scope > *')
  await expect(sidebarLogo).toHaveCSS('height', `${ACCOUNT_LOGO_HEIGHT}px`)
  await expect(page.getByRole('navigation', { name: 'Onglets' })).toBeHidden()
  const content = page.getByRole('main').locator(':scope > *')
  const breadcrumb = page.getByRole('navigation', { name: "Fil d'Ariane" })
  const theListInTheBreadcrumb = breadcrumb.getByRole('link', { name: 'Organisations' })
  const theCardsLongName = breadcrumb.getByText(A_NAME_TOO_LONG_FOR_THE_TOP_BAR)
  let anOrganizationsCard = ''

  await test.step('on a large screen, the organizations’ table and its reading pane spread to the widest content', async () => {
    await page.setViewportSize({ width: 1920, height: 1080 })
    await page.goto('/organizations')
    const table = page.getByRole('table')
    const readingPane = page.getByRole('complementary', { name: /^Aperçu/ })
    await expect(table).toBeVisible()
    await expect(readingPane).toBeVisible()
    const list = await table.boundingBox()
    const pane = await readingPane.boundingBox()
    if (!list || !pane) throw new Error('The page shows no list or no reading pane.')
    expect(pane.x + pane.width - list.x).toBe(WIDEST_CONTENT)
  })

  await test.step('on a very large screen, an organization’s card stops at the widest content, centred', async () => {
    await page.setViewportSize({ width: 2560, height: 1440 })
    await page.getByRole('table').getByRole('link').first().click()
    await expect(page).toHaveURL(/\/organizations\/[^/]+$/)
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    const main = await page.getByRole('main').boundingBox()
    const card = await content.boundingBox()
    if (!main || !card) throw new Error('The page shows no content.')
    expect(card.width).toBe(WIDEST_CONTENT)
    expect(card.x - main.x, 'as much room on the left as on the right').toBeCloseTo(
      main.x + main.width - (card.x + card.width),
      0,
    )
  })

  await test.step('on a computer, the card’s breadcrumb keeps a long name on the list’s line, cut', async () => {
    anOrganizationsCard = new URL(page.url()).pathname
    await organizationsWithANameTooLong(page)
    await page.setViewportSize({ width: 1280, height: 720 })
    await page.reload()
    await expect(theCardsLongName).toBeVisible()
    await expect.poll(() => widthCutOff(theCardsLongName), 'the name cut').toBeGreaterThan(0)
    const [list, name] = [await theListInTheBreadcrumb.boundingBox(), await theCardsLongName.boundingBox()]
    if (!list || !name) throw new Error('The breadcrumb shows no list or no name.')
    expect(Math.abs(name.y - list.y), 'the name on the list’s line').toBeLessThanOrEqual(ONE_PIXEL)
    expect(name.height, 'one line').toBeLessThanOrEqual(list.height + ONE_PIXEL)
    await page.unroute(AN_ORGANIZATION)
  })

  await test.step('« Nouvelle organisation » keeps its reading width', async () => {
    await page.goto('/organizations/new')
    const form = page.getByRole('main').locator('form').first()
    await expect(form).toBeVisible()
    expect((await form.boundingBox())?.width).toBe(READING_WIDTH)
  })

  await page.goto('/')
  await expect(page.getByRole('heading', { name: /Bonjour/ })).toBeVisible()
  await page.setViewportSize({ width: 390, height: 844 })
  const mobileHeaderLogo = page.getByRole('banner').locator(':scope > span')
  await expect(mobileHeaderLogo).toHaveCSS('height', `${ACCOUNT_LOGO_HEIGHT}px`)

  await test.step('on a phone, the tab bar takes the sidebar’s place, each tab under a thumb', async () => {
    const tabBar = page.getByRole('navigation', { name: 'Onglets' })
    await expect(tabBar).toBeVisible()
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
    const thePage = await content.boundingBox()
    expect(thePage?.x, 'the page keeps its margin on the left').toBe(PHONE_MARGIN)
    expect(thePage?.width, 'and on the right').toBe(390 - 2 * PHONE_MARGIN)
    for (const tab of await tabBar.locator('a, button').all()) {
      expect((await tab.boundingBox())?.height).toBeGreaterThanOrEqual(A_THUMB)
    }
    for (const button of await page.getByRole('main').locator('[data-slot="button"]:visible').all()) {
      expect((await button.boundingBox())?.height).toBeGreaterThanOrEqual(A_THUMB)
    }
  })

  await test.step('on a phone, a card’s top bar keeps « ‹ Organisations », which leads to the list', async () => {
    await page.goto(anOrganizationsCard)
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    await expect(theListInTheBreadcrumb).toBeVisible()
    await expect(breadcrumb.locator('[aria-current="page"]'), 'the card’s header names it').toBeHidden()
    await theListInTheBreadcrumb.click()
    await expect(page).toHaveURL(/\/organizations(\?.*)?$/)
  })
})

test('on a large screen, the calendar’s header and whole-day band keep each day over its column of hours', async ({
  page,
}) => {
  await signInOnTheSignInScreen(page)
  await page.setViewportSize({ width: 1920, height: 1080 })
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

/** A call whose end has passed, still to process, which offers no gesture. */
const anEndedCall = {
  exchange: {
    id: AN_ENDED_CALL_ID,
    channel: 'call',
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
    _links: { self: { href: `/api/exchanges/${AN_ENDED_CALL_ID}`, method: 'GET' } },
  },
  interlocutor: { kind: 'organization', id: AN_ENDED_CALL_ID, name: 'Babbage & Co', presence: 'present' },
}

/** A to-do a day late, with its box to tick it off. */
const aLateToDo = {
  toDo: {
    id: A_LATE_TO_DO_ID,
    text: 'Rappeler Babbage & Co',
    dueOn: '2026-01-05',
    dueAt: '09:00',
    doneAt: null,
    heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' } },
    contact: null,
    _links: {
      self: { href: `/api/to-dos/${A_LATE_TO_DO_ID}`, method: 'GET' },
      tickOff: { href: `/api/to-dos/${A_LATE_TO_DO_ID}/done`, method: 'POST' },
    },
  },
  daysOverdue: 1,
}

/** « À traiter » holds an ended call and a late to-do, whatever the local data say. */
async function aCallAndAToDoToProcess(page: Page) {
  await page.route(
    (url) => url.pathname === '/api/me/exchanges-to-process',
    async (route) => {
      const response = await route.fetch()
      await route.fulfill({
        response,
        json: { ...(await response.json()), items: [anEndedCall], toDos: [aLateToDo], contactsToAttach: [] },
      })
    },
  )
}

/** The left edge of each line's tile and title, in the order « À traiter » lists them. */
const columnsOfWhatIsToProcess = (list: Locator) =>
  list.locator(':scope > li').evaluateAll((lines) =>
    lines.map((line) => ({
      tile: line.querySelector('[data-tile], [role=img]')?.getBoundingClientRect().left ?? Number.NaN,
      title: line.querySelector('[data-slot=line-title]')?.getBoundingClientRect().left ?? Number.NaN,
    })),
  )

test('on a large screen, « À traiter » lines up a call’s and a to-do’s tiles in one column, and their titles in another', async ({
  page,
}) => {
  await aCallAndAToDoToProcess(page)
  await page.setViewportSize({ width: 1920, height: 1080 })
  await signInOnTheSignInScreen(page)
  const list = page.getByRole('list', { name: 'À traiter' })
  await expect(list.getByRole('checkbox')).toBeVisible()

  const [call, toDo] = await columnsOfWhatIsToProcess(list)
  if (!call || !toDo) throw new Error('« À traiter » does not list the call and the to-do')
  expect(Math.abs(call.tile - toDo.tile), 'their tiles on one column').toBeLessThanOrEqual(ONE_PIXEL)
  expect(Math.abs(call.title - toDo.title), 'their titles on one column').toBeLessThanOrEqual(ONE_PIXEL)
})
