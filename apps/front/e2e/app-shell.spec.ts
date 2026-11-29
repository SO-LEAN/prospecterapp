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
