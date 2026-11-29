import { expect, test } from './fixtures'
import { signInOnTheSignInScreen } from './sign-in'

/** The smallest target a thumb hits without aiming. */
const A_THUMB = 44

test('signed in, the logo keeps its size in the sidebar and in the mobile header', async ({ page }) => {
  const SIDEBAR_LOGO_SIDE = 32
  const MOBILE_HEADER_LOGO_SIDE = 28
  await signInOnTheSignInScreen(page)

  const sidebarLogo = page.getByRole('link', { name: 'Prospecter', exact: true }).locator('svg')
  await expect(sidebarLogo).toHaveCSS('width', `${SIDEBAR_LOGO_SIDE}px`)
  await expect(page.getByRole('navigation', { name: 'Onglets' })).toBeHidden()

  await page.setViewportSize({ width: 390, height: 844 })
  const mobileHeaderLogo = page.getByRole('banner').locator('svg[viewBox="0 0 64 64"]')
  await expect(mobileHeaderLogo).toHaveCSS('width', `${MOBILE_HEADER_LOGO_SIDE}px`)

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
    for (const tab of await tabBar.locator('a, button').all()) {
      expect((await tab.boundingBox())?.height).toBeGreaterThanOrEqual(A_THUMB)
    }
    for (const button of await page.getByRole('main').locator('[data-slot="button"]:visible').all()) {
      expect((await button.boundingBox())?.height).toBeGreaterThanOrEqual(A_THUMB)
    }
  })
})

/** The widest a page's content goes, so that a line still reads on a very large screen. */
const WIDEST_CONTENT = 1600
/** The reading width a creation form keeps (`max-w-3xl`). */
const READING_WIDTH = 768
/** The margin a phone leaves on each side of the page. */
const PHONE_MARGIN = 16

test('a page takes the screen’s width up to its widest, centred, and a form keeps its reading width', async ({
  page,
}) => {
  await signInOnTheSignInScreen(page)
  const content = page.getByRole('main').locator(':scope > *')

  await test.step('on a large screen, the organizations’ table spreads to the widest content', async () => {
    await page.setViewportSize({ width: 1920, height: 1080 })
    await page.goto('/organizations')
    const table = page.getByRole('table')
    await expect(table).toBeVisible()
    expect((await table.boundingBox())?.width).toBe(WIDEST_CONTENT)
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

  await test.step('« Nouvelle organisation » keeps its reading width', async () => {
    await page.goto('/organizations/new')
    const form = page.getByRole('main').locator('form').first()
    await expect(form).toBeVisible()
    expect((await form.boundingBox())?.width).toBeLessThanOrEqual(READING_WIDTH)
  })

  await test.step('on a phone, the page keeps its margins', async () => {
    await page.setViewportSize({ width: 390, height: 844 })
    await page.goto('/organizations')
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    const card = await content.boundingBox()
    expect(card?.x).toBe(PHONE_MARGIN)
    expect(card?.width).toBe(390 - 2 * PHONE_MARGIN)
  })
})
