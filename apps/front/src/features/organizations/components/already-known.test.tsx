import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { noOrganizationClues, noPersonClues } from '../identification'
import { AlreadyKnownContact, AlreadyKnownOrganization } from './already-known'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

/** The note's title, its question mark after a narrow no-break space. */
const ALREADY_KNOWN = /^Déjà dans votre base\s\?$/

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'
const SAFRAN_LANDING = '0190a1c0-0000-7000-8000-00000000a002'
const NICOLAS = '0190a1c0-0000-7000-8000-00000000c001'

function theApiIdentifies(organizations: unknown[]) {
  theApi.mockImplementation(async () => Response.json({ persons: [], organizations }))
}

const sentBodies = async () =>
  Promise.all(theApi.mock.calls.map(([request]) => (request as Request).clone().json()))

function renderIt(ui: React.ReactNode) {
  return renderInARouter(<QueryClientProvider client={new QueryClient()}>{ui}</QueryClientProvider>)
}

afterEach(() => {
  theApi.mockReset()
})

describe('AlreadyKnownOrganization', () => {
  it('shows the organization its website designates, with a link to its card', async () => {
    theApiIdentifies([{ status: 'known', candidates: [{ id: SAFRAN, name: 'Safran SA' }] }])

    await renderIt(
      <AlreadyKnownOrganization clues={{ ...noOrganizationClues(), website: 'safran-group.com' }} />,
    )

    const note = await screen.findByRole('note', { name: ALREADY_KNOWN })
    expect(note).toHaveTextContent('Cette organisation est déjà dans votre base :')
    expect(screen.getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
    expect(await sentBodies()).toEqual([
      { persons: [], organizations: [{ ...noOrganizationClues(), website: 'safran-group.com' }] },
    ])
  })

  it('proposes the organizations its name resembles, to confirm', async () => {
    theApiIdentifies([
      {
        status: 'toConfirm',
        candidates: [
          { id: SAFRAN, name: 'Safran SA' },
          { id: SAFRAN_LANDING, name: 'Safran Landing Systems' },
        ],
      },
    ])

    await renderIt(<AlreadyKnownOrganization clues={{ ...noOrganizationClues(), name: 'Safran' }} />)

    const note = await screen.findByRole('note', { name: ALREADY_KNOWN })
    expect(note).toHaveTextContent('Elle ressemble à ces organisations de votre base :')
    expect(screen.getAllByRole('link').map((link) => [link.textContent, link.getAttribute('href')])).toEqual([
      ['Safran SA', `/organizations/${SAFRAN}`],
      ['Safran Landing Systems', `/organizations/${SAFRAN_LANDING}`],
    ])
  })

  it('shows nothing for an organization the account does not know', async () => {
    theApiIdentifies([{ status: 'new', candidates: [] }])

    await renderIt(<AlreadyKnownOrganization clues={{ ...noOrganizationClues(), name: 'Dassault' }} />)

    await waitFor(() => expect(theApi).toHaveBeenCalledOnce())
    expect(screen.queryByRole('note')).not.toBeInTheDocument()
  })

  it('asks nothing while no clue is typed', async () => {
    theApiIdentifies([{ status: 'new', candidates: [] }])

    await renderIt(<AlreadyKnownOrganization clues={{ ...noOrganizationClues(), name: ' ' }} />)

    await new Promise((resolve) => setTimeout(resolve, 400))
    expect(theApi).not.toHaveBeenCalled()
  })
})

describe('AlreadyKnownContact', () => {
  it('shows the contact their e-mail designates, with a link to their card', async () => {
    theApi.mockImplementation(async () =>
      Response.json({
        persons: [{ status: 'known', candidates: [{ id: NICOLAS, name: 'Nicolas Bonnet' }] }],
        organizations: [],
      }),
    )

    await renderIt(<AlreadyKnownContact clues={{ ...noPersonClues(), emails: ['n.bonnet@safran.test'] }} />)

    const note = await screen.findByRole('note', { name: ALREADY_KNOWN })
    expect(note).toHaveTextContent('Cette personne est déjà dans votre base :')
    expect(screen.getByRole('link', { name: 'Nicolas Bonnet' })).toHaveAttribute(
      'href',
      `/contacts/${NICOLAS}`,
    )
    expect(await sentBodies()).toEqual([
      { persons: [{ ...noPersonClues(), emails: ['n.bonnet@safran.test'] }], organizations: [] },
    ])
  })

  it('proposes the namesakes, to confirm', async () => {
    theApi.mockImplementation(async () =>
      Response.json({
        persons: [{ status: 'toConfirm', candidates: [{ id: NICOLAS, name: 'Nicolas Bonnet' }] }],
        organizations: [],
      }),
    )

    await renderIt(
      <AlreadyKnownContact clues={{ ...noPersonClues(), firstName: 'Nicolas', lastName: 'Bonnet' }} />,
    )

    const note = await screen.findByRole('note', { name: ALREADY_KNOWN })
    expect(note).toHaveTextContent('Elle ressemble à ces contacts de votre base :')
    expect(screen.getByRole('link', { name: 'Nicolas Bonnet' })).toHaveAttribute(
      'href',
      `/contacts/${NICOLAS}`,
    )
  })
})
