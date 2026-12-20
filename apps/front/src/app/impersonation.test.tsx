import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { useImpersonation } from '@/shared/auth/impersonation'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The super administrator takes a member's place, then leaves it (ADR 0262). */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theSession = vi.hoisted(() => ({
  accessToken: vi.fn<() => Promise<string | null>>(async () => 'an access token'),
  renewedAccessToken: async () => null,
  signOut: vi.fn(async () => {}),
  signOutEverywhere: vi.fn(async () => {}),
}))

vi.mock('@/shared/auth/session', () => ({ session: theSession }))

/** My account leads the super administrator, and nobody else, to the members whose place they take. */
const theSuperAdministrator: Account = {
  name: { firstName: 'Claire', lastName: 'Rousseau' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'SOLEAN IT' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    signUps: { href: '/api/sign-ups', method: 'GET' },
    members: { href: '/api/members', method: 'GET' },
  },
}

const JULIE = '0190a1c0-0000-7000-8000-00000000c001'

/** Julie, a member of another account, as the lookup by her login email finds her. */
const julieFound = {
  id: JULIE,
  _links: { self: { href: '/api/members?loginEmail=julie@example.com', method: 'GET' } },
}

/** The member whose place I take, as the switch header names them on each request read. */
const theMembersNamed: (string | null)[] = []

/** The API serves my account, the shell's reads and the given answers, by path and query. */
function theApiAnswers(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    theMembersNamed.push(request.headers.get('X-Switch-User'))
    const url = new URL(request.url)
    const answered: Record<string, unknown> = {
      '/api/me': theSuperAdministrator,
      '/api/sign-ups': { items: [], _links: { self: { href: '/api/sign-ups', method: 'GET' } } },
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      '/api/sign-ups/awaiting-validation': {
        count: 0,
        _links: { self: { href: '/api/sign-ups/awaiting-validation', method: 'GET' } },
      },
      ...answers,
    }
    const answer = answered[`${url.pathname}${url.search}`] ?? answered[url.pathname]
    if (typeof answer === 'function') return answer()
    return Response.json(answer ?? { items: [], _links: {} })
  })
}

describe('taking a member’s place', () => {
  afterEach(() => {
    theApi.mockReset()
    theMembersNamed.length = 0
    useImpersonation.getState().stop()
  })

  it('is an entry of the super administrator’s menu', async () => {
    theApiAnswers()
    await renderTheSpaAt('/super-admin/sign-ups')

    const menu = await screen.findByRole('navigation', { name: 'Menu du super administrateur' })

    expect(within(menu).getByRole('link', { name: 'Prendre la place d’un membre' })).toBeInTheDocument()
  })

  it('finds the member by their login email, then shows Prospecter as they see it', async () => {
    theApiAnswers({ '/api/members?loginEmail=julie%40example.com': julieFound })
    const router = await renderTheSpaAt('/super-admin/members')

    await userEvent.type(await screen.findByLabelText('E-mail de connexion du membre'), 'julie@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'Prendre sa place' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/'))
    expect(theMembersNamed.at(0), 'the lookup names nobody').toBeNull()
    await waitFor(() => expect(theMembersNamed.at(-1)).toBe(JULIE))
  })

  it('tells an email that no member signs in with on its field, and takes nobody’s place', async () => {
    theApiAnswers({
      '/api/members?loginEmail=nobody%40example.com': () =>
        Response.json(
          {
            title: 'Not Found',
            status: 404,
            detail: 'No member signs in with this email.',
            reason: 'unknownLoginEmail',
          },
          { status: 404 },
        ),
    })
    const router = await renderTheSpaAt('/super-admin/members')

    const field = await screen.findByLabelText('E-mail de connexion du membre')
    await userEvent.type(field, 'nobody@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'Prendre sa place' }))

    expect(await screen.findByText('Aucun membre ne se connecte avec cet e-mail.')).toBeInTheDocument()
    expect(field).toHaveAttribute('aria-invalid', 'true')
    expect(router.state.location.pathname).toBe('/super-admin/members')
    expect(useImpersonation.getState().member).toBeNull()
  })

  it('recalls whose place I take in a banner above Prospecter', async () => {
    theApiAnswers()
    useImpersonation.getState().start({ id: JULIE, loginEmail: 'julie@example.com' })
    await renderTheSpaAt('/catalogue')

    const banner = await screen.findByRole('region', { name: 'À la place d’un membre' })

    expect(banner).toHaveTextContent('Vous êtes à la place de julie@example.com')
  })

  it('leaves the member’s place, back to the super administrator’s mode as myself', async () => {
    theApiAnswers()
    useImpersonation.getState().start({ id: JULIE, loginEmail: 'julie@example.com' })
    const router = await renderTheSpaAt('/catalogue')

    await userEvent.click(await screen.findByRole('button', { name: 'Quitter sa place' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/super-admin/sign-ups'))
    expect(useImpersonation.getState().member).toBeNull()
    expect(screen.queryByRole('region', { name: 'À la place d’un membre' })).not.toBeInTheDocument()
    expect(theMembersNamed.at(-1)).toBeNull()
  })

  it('ends with my sign-out, so that nobody signs in in the member’s place', async () => {
    theApiAnswers()
    useImpersonation.getState().start({ id: JULIE, loginEmail: 'julie@example.com' })
    const router = await renderTheSpaAt('/catalogue')

    await userEvent.click(await screen.findByRole('button', { name: 'Claire Rousseau, menu du compte' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Se déconnecter' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/auth/sign-in'))
    expect(theSession.signOut).toHaveBeenCalled()
    expect(useImpersonation.getState().member).toBeNull()
  })
})
