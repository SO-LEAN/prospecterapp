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
const ACTIVE_ORGANIZATIONS = 'Organisations actives'
/** The labels of the dashboard's cards, the longest of which wrap onto two lines at 1280 px and on a phone. */
const FIGURE_LABELS = [
  ACTIVE_ORGANIZATIONS,
  'Contacts',
  'Échanges tenus',
  'Échanges ce mois-ci',
  'Rendez-vous à venir',
]
/** The widths a member reads the dashboard at: a laptop, a large screen and a phone. */
const WIDTHS = [
  { name: 'at 1280 px', width: 1280, height: 800 },
  { name: 'at 1920 px', width: 1920, height: 1080 },
  { name: 'on a phone', width: 390, height: 844 },
]
const asTheDashboardWritesIt = new Intl.NumberFormat('fr-FR')

test.skip(!RUN, 'make e2e opens the account of a founder by the console first')

/** The figure a card of the dashboard shows under its label, before the line that details it. */
function figureOf(page: Page, label: string) {
  return labelOf(page, label).locator('xpath=following-sibling::*[1]')
}

/** A card's label, in the page's content: the navigation names some of the same places. */
function labelOf(page: Page, label: string) {
  return page.getByRole('main').getByText(label, { exact: true })
}

/** A label is cut when its text overflows its box, across or down. */
const isCut = (label: Locator) =>
  label.evaluate(
    (element: HTMLElement) =>
      element.scrollWidth > element.clientWidth || element.scrollHeight > element.clientHeight,
  )

/** The cards of a row start at the same height, so their labels' tops group them by row. */
async function expectEachRowsFiguresAligned(page: Page, width: string) {
  const figureTopsByRow = new Map<number, Map<string, number>>()
  for (const label of FIGURE_LABELS) {
    const labelBox = await labelOf(page, label).boundingBox()
    const figureBox = await figureOf(page, label).boundingBox()
    if (!labelBox || !figureBox) throw new Error(`${width}: the card « ${label} » is not shown`)
    const row = figureTopsByRow.get(labelBox.y) ?? new Map<string, number>()
    figureTopsByRow.set(labelBox.y, row.set(label, figureBox.y))
  }
  for (const row of figureTopsByRow.values()) {
    const [first] = row.values()
    expect(Object.fromEntries(row), `${width}: the figures of a row share one line`).toEqual(
      Object.fromEntries([...row.keys()].map((label) => [label, first])),
    )
  }
}

async function countOf(page: Page, label: string): Promise<number> {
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

    await expect(figureOf(page, ACTIVE_ORGANIZATIONS), 'counted by the worker, then read again').toHaveText(
      asTheDashboardWritesIt.format(before + 1),
    )
  })

  for (const { name, width, height } of WIDTHS) {
    await test.step(`${name}, each row's figures line up, and no label is cut`, async () => {
      await page.setViewportSize({ width, height })
      await expect(figureOf(page, 'Rendez-vous à venir')).toBeVisible()
      await expectEachRowsFiguresAligned(page, name)
      for (const label of FIGURE_LABELS) {
        expect(await isCut(labelOf(page, label)), `${name}: « ${label} » is cut`).toBe(false)
      }
    })
  }
})
