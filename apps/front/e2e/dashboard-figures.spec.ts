import type { Locator, Page } from '@playwright/test'
import { expect, test } from './fixtures'
import { SIGNED_IN_WITHIN, submitTheSignInScreen } from './sign-in'
import { unique } from './unique'

/**
 * The run of `make e2e`, which opens an account by the console before the journeys: its founder, whose figures no
 * other journey changes, lets this one read them as they were counted (ADR 0122); it runs after the main journey, alone
 * (ADR 0136).
 */
const RUN = process.env.E2E_RUN
/** The active organizations' figure, in the singular up to one. */
const ACTIVE_ORGANIZATIONS = /organisations? actives?/
const UPCOMING = 'Rendez-vous à venir'
/** The widths a member reads the dashboard at: a laptop, a large screen and a phone. */
const WIDTHS = [
  { name: 'at 1280 px', width: 1280, height: 800 },
  { name: 'at 1920 px', width: 1920, height: 1080 },
  { name: 'on a phone', width: 390, height: 844 },
]

test.skip(!RUN, 'make e2e opens the account of a founder by the console first')

/** The line of my other figures, under what I have to process and my agenda. */
const myFigures = (page: Page) => page.getByRole('list', { name: 'Mes chiffres' })

/** A figure of the line, its count before what it counts. */
const figureOf = (page: Page, label: RegExp) =>
  myFigures(page).getByRole('listitem').filter({ hasText: label })

/** The upcoming appointments' card label, beside the agenda. */
const upcomingLabelOf = (page: Page) => page.getByRole('main').getByText(UPCOMING, { exact: true })

/** A label is cut when its text overflows its box, across or down. */
const isCut = (label: Locator) =>
  label.evaluate(
    (element: HTMLElement) =>
      element.scrollWidth > element.clientWidth || element.scrollHeight > element.clientHeight,
  )

/** Each figure of the line stays whole, inside the screen's width. */
async function expectEachFigureInside(page: Page, width: number, name: string) {
  for (const figure of await myFigures(page).getByRole('listitem').all()) {
    const written = await figure.textContent()
    const box = await figure.boundingBox()
    if (!box) throw new Error(`${name}: « ${written} » is not shown`)
    expect(box.x + box.width, `${name}: « ${written} » overflows`).toBeLessThanOrEqual(width)
    expect(await linesOf(figure), `${name}: « ${written} » breaks across lines`).toBe(1)
  }
}

/** How many lines a figure's text takes on the screen. */
const linesOf = (figure: Locator) =>
  figure.evaluate((element: HTMLElement) => {
    const text = document.createRange()
    text.selectNodeContents(element)
    return new Set([...text.getClientRects()].map((line) => Math.round(line.top))).size
  })

async function countOf(page: Page, label: RegExp): Promise<number> {
  return Number(((await figureOf(page, label).textContent()) ?? '').replace(/\D/g, ''))
}

test('the founder the console made, their profile written by the reactions, counts the organization they start', async ({
  page,
}) => {
  await test.step('the founder signs in, a member with an empty profile, written by the reactions', async () => {
    await submitTheSignInScreen(page, `founder-${RUN}@e2e.test`)
    await expect(page.getByRole('heading', { name: 'Complétez votre profil' })).toBeVisible(SIGNED_IN_WITHIN)
  })

  await test.step('their name given, the dashboard of their account', async () => {
    await page.getByLabel('Prénom').fill('Ada')
    await page.getByLabel('Nom', { exact: true }).fill('Lovelace')
    await page.getByRole('button', { name: 'Continuer' }).click()
    await expect(page.getByRole('heading', { name: 'Bonjour Ada' })).toBeVisible()
  })

  await test.step('an organization started is counted among the active ones of the dashboard', async () => {
    const before = await countOf(page, ACTIVE_ORGANIZATIONS)
    await page
      .getByRole('navigation', { name: 'Navigation principale' })
      .getByRole('link', { name: 'Organisations' })
      .click()
    await page.getByRole('link', { name: 'Nouvelle organisation' }).first().click()
    await page.getByLabel('Raison sociale').fill(`E2E counted ${unique()}`)
    await page.getByRole('button', { name: 'Commencer à prospecter' }).click()
    await expect(page.getByText(/^Vous prospectez /)).toBeVisible()
    await page
      .getByRole('link', { name: /^Aujourd’hui/ })
      .first()
      .click()

    await expect
      .poll(() => countOf(page, ACTIVE_ORGANIZATIONS), { message: 'counted by the worker, then read again' })
      .toBe(before + 1)
  })

  for (const { name, width, height } of WIDTHS) {
    await test.step(`${name}, the appointments to come stay whole, and each figure of the line inside the screen`, async () => {
      await page.setViewportSize({ width, height })
      await expect(upcomingLabelOf(page)).toBeVisible()
      expect(await isCut(upcomingLabelOf(page)), `${name}: « ${UPCOMING} » is cut`).toBe(false)
      await expectEachFigureInside(page, width, name)
    })
  }
})
