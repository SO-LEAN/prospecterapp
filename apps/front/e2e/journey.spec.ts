import type { Page } from '@playwright/test'
import { expect, test } from './fixtures'
import { SIGN_IN_PAGE, signInOnTheSignInScreen } from './sign-in'
import { SPA_URL } from './stack'
import { unique } from './unique'

/** Where the double of the geocoder places Strasbourg, each time; a place it does not know, it places nowhere. */
const IN_STRASBOURG = '48.5834%2C7.7456'
const AN_UNKNOWN_PLACE = 'Nulle-Part'
/** The account the double of Google connects (docker/nginx/conf.d/google-double.conf). */
const ACCOUNT_OF_THE_DOUBLE = 'agenda@solean-it.io'
const theConnectButton = (page: Page) => page.getByRole('button', { name: 'Connecter', exact: true })
const theDisconnectButton = (page: Page) => page.getByRole('button', { name: 'Déconnecter' })

async function disconnectGoogle(page: Page) {
  await theDisconnectButton(page).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Déconnecter' }).click()
  await expect(theConnectButton(page)).toBeVisible()
}

/**
 * Fifteen steps, some thirty screens, a reaction and the sign-out: about 60 seconds on the CI's runner. The budget
 * doubles that until the journey is split.
 */
const LONGER_THAN_A_JOURNEY_MS = 120_000

test('sign in, start prospecting an organization, change it section by section, find it and sign out', async ({
  page,
}) => {
  test.setTimeout(LONGER_THAN_A_JOURNEY_MS)
  const name = `E2E ${unique()}`
  const organizationPage = page.getByRole('heading', { name })
  const theBreadcrumb = page.getByRole('navigation', { name: "Fil d'Ariane" })
  let organizationUrl = ''

  async function myOrganizationIn(city: string) {
    await page.goto('/settings/organization')
    await page.getByRole('button', { name: 'Modifier : Adresse de mon organisation' }).click()
    await page.getByLabel('Ville').fill(city)
    await page.getByRole('button', { name: 'Enregistrer' }).click()
    await expect(page.getByRole('main').locator('address').getByText(city)).toBeVisible()
  }

  await test.step('sign in', async () => {
    await signInOnTheSignInScreen(page)
    await expect(page).toHaveURL(`${SPA_URL}/`)
  })

  await test.step('start prospecting an organization', async () => {
    await page
      .getByRole('navigation', { name: 'Navigation principale' })
      .getByRole('link', { name: 'Organisations' })
      .click()
    await page.getByRole('link', { name: 'Nouvelle organisation' }).first().click()
    await page.getByLabel('Raison sociale').fill(name)
    await page.getByLabel('E-mail').fill(`contact+${unique()}@e2e.test`)
    await page.getByLabel('Ville').fill('Strasbourg')
    await page.getByRole('button', { name: 'Commencer à prospecter' }).click()

    await expect(organizationPage).toBeVisible()
    await expect(page.getByText(`Vous prospectez ${name}`)).toBeVisible()
    await expect(page.getByText('Strasbourg', { exact: true })).toBeVisible()
    await expect(page.getByRole('button', { name: 'Supprimer' }), 'no logo to remove').toHaveCount(0)
    await expect(page.getByRole('button', { name: 'Détacher' }), 'no holding to detach from').toHaveCount(0)
  })

  await test.step('find it in my organizations', async () => {
    await page.getByRole('link', { name: 'Organisations' }).first().click()
    await page.getByRole('searchbox').fill(name)
    await expect(page).toHaveURL(new RegExp(`q=${encodeURIComponent(name).replace(/%20/g, '\\+|%20')}`))
    await expect(page.getByRole('link', { name: new RegExp(name) })).toBeVisible()
  })

  await test.step('back from the organization returns to the filtered list', async () => {
    await page.getByRole('link', { name: new RegExp(name) }).click()
    await expect(organizationPage).toBeVisible()
    await theBreadcrumb.getByRole('link', { name: 'Organisations' }).click()
    await expect(page.getByRole('searchbox')).toHaveValue(name)
  })

  await test.step('the search’s marker on the map opens a quick look, then the organization', async () => {
    await page.getByRole('tab', { name: 'Carte' }).click()
    await page.getByRole('button', { name, exact: true }).dispatchEvent('click')
    await page.getByRole('link', { name: 'Voir la fiche' }).click()
    await expect(organizationPage).toBeVisible()
  })

  await test.step('a section changes alone, the others stay as they were', async () => {
    await page.getByRole('button', { name: 'Modifier : Coordonnées' }).click()
    const linkedInAddress = `linkedin.com/company/a-company-whose-identifier-is-long-${unique()}`
    await page.getByLabel(/^Téléphone/).fill('03 88 00 00 00')
    await page.getByLabel(/^Ajouter un lien/).fill(linkedInAddress)
    await page.getByLabel(/^Ajouter un lien/).press('Enter')
    await page.getByRole('button', { name: 'Enregistrer' }).click()

    await expect(page.getByRole('link', { name: '+33 3 88 00 00 00' })).toHaveAttribute(
      'href',
      'tel:+33388000000',
    )
    const linkedInPage = page.getByRole('link', { name: linkedInAddress })
    const cutShort = await linkedInPage
      .locator('span.truncate')
      .evaluate((address) => address.scrollWidth > address.clientWidth)
    expect(cutShort, 'a long LinkedIn page is cut short within its card').toBe(true)
    await expect(organizationPage).toBeVisible()
    await expect(page.getByText('Strasbourg', { exact: true })).toBeVisible()
    organizationUrl = page.url()
  })

  await test.step('leaving a section form, then back, returns to the map', async () => {
    await page.getByRole('button', { name: 'Modifier : Observations' }).click()
    await page.getByRole('button', { name: 'Annuler' }).click()
    await expect(organizationPage).toBeVisible()
    await theBreadcrumb.getByRole('link', { name: 'Organisations' }).click()
    await expect(page.getByRole('tab', { name: 'Carte' })).toHaveAttribute('aria-selected', 'true')
  })

  await test.step('an organization that is not a UUID is not found', async () => {
    await page.goto('/organizations/42')
    await expect(page.getByText(/introuvable/i).first()).toBeVisible()
    await page.goto('/')
  })

  await test.step('a contact is collected from the organization, listed with it, then removed and so erased', async () => {
    const lastName = `Lovelace ${unique()}`
    const contact = `Ada ${lastName}`
    await page.goto(organizationUrl)
    await page.getByRole('button', { name: 'Modifier : Contacts' }).click()
    await page.getByLabel('Prénom').fill('Ada')
    await page.getByLabel('Nom', { exact: true }).fill(lastName)
    await page.getByLabel(/^Fonction/).fill('Directrice commerciale')
    await page.getByLabel('E-mail').fill(`ada.${unique()}@acme.test`)
    await page.getByRole('button', { name: 'Enregistrer le contact' }).click()
    await expect(page.getByRole('link', { name: contact, exact: true })).toBeVisible()

    await page
      .getByRole('navigation', { name: 'Navigation principale' })
      .getByRole('link', { name: 'Contacts' })
      .click()
    const listed = page.getByRole('row').filter({ hasText: lastName })
    await expect(listed.getByRole('link', { name })).toBeVisible()

    await page.goto(organizationUrl)
    await page.getByRole('button', { name: `Retirer ${contact} des contacts` }).click()
    await page.getByRole('button', { name: 'Retirer', exact: true }).click()
    await expect(page.getByText('Aucun contact rattaché.')).toBeVisible()
    await page
      .getByRole('navigation', { name: 'Navigation principale' })
      .getByRole('link', { name: 'Contacts' })
      .click()
    await expect(page.getByRole('link', { name: new RegExp(lastName) }), 'erased by a reaction').toHaveCount(
      0,
    )
  })

  await test.step('an address the geocoder does not know places nothing: the route has its arrival only', async () => {
    await myOrganizationIn(AN_UNKNOWN_PLACE)

    await page.goto(organizationUrl)
    await expect(page.getByRole('link', { name: 'Itinéraire' })).toHaveAttribute(
      'href',
      `https://www.openstreetmap.org/directions?to=${IN_STRASBOURG}`,
    )
  })

  await test.step('the route to the organization starts from my organization', async () => {
    await myOrganizationIn('Strasbourg')

    await page.goto(organizationUrl)
    await expect(page.getByRole('link', { name: 'Itinéraire' })).toHaveAttribute(
      'href',
      `https://www.openstreetmap.org/directions?from=${IN_STRASBOURG}&to=${IN_STRASBOURG}`,
    )
  })

  await test.step('stopping to prospect the organization removes it', async () => {
    await page.goto(organizationUrl)
    await page.getByRole('button', { name: 'Autres actions' }).click()
    await page.getByRole('menuitem', { name: 'Arrêter de prospecter' }).click()
    await page.getByRole('button', { name: 'Arrêter définitivement' }).click()
    await expect(page.getByRole('heading', { name: 'Organisations' })).toBeVisible()
    await expect(page.getByRole('link', { name })).toHaveCount(0)
    await page.goto('/')
  })

  await test.step('my account changes section by section', async () => {
    await page.getByRole('button', { name: /menu du compte/ }).click()
    await page.getByRole('menuitem', { name: 'Réglages' }).click()
    await expect(page).toHaveURL(/\/settings\/profile$/)
    await page.getByRole('button', { name: 'Modifier : Nom' }).click()
    await page.getByLabel('Prénom').fill('Paul')
    await page.getByRole('button', { name: 'Enregistrer' }).click()

    await expect(page.getByRole('button', { name: 'Modifier : Nom' })).toBeVisible()
    await expect(page.getByRole('main').getByText('Paul', { exact: true })).toBeVisible()
  })

  await test.step('my Google account connects through Google, its double, then disconnects', async () => {
    await page.goto('/settings/connectors')
    await expect(theConnectButton(page).or(theDisconnectButton(page))).toBeVisible()
    if (await theDisconnectButton(page).isVisible()) {
      await disconnectGoogle(page)
    }

    await theConnectButton(page).click()
    await expect(page.getByText('Votre compte Google est connecté.')).toBeVisible()
    await expect(page).toHaveURL(/\/settings\/connectors$/)
    await page.reload()
    await expect(
      page.getByText(`Connecté au compte ${ACCOUNT_OF_THE_DOUBLE}`),
      'checked again with Google',
    ).toBeVisible()

    await disconnectGoogle(page)
    await expect(page.getByText('Votre compte Google est déconnecté.')).toBeVisible()
  })

  await test.step('sign out', async () => {
    await page.getByRole('button', { name: /menu du compte/ }).click()
    await page.getByRole('menuitem', { name: 'Se déconnecter', exact: true }).click()
    await expect(page).toHaveURL(SIGN_IN_PAGE)
    await page.goto(organizationUrl)
    await expect(page, 'signed out of the tab').toHaveURL(SIGN_IN_PAGE)
  })
})
