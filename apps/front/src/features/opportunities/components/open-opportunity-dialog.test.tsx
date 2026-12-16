import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { OpenOpportunityDialog, type Proposed } from './open-opportunity-dialog'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

const SAFRAN = '0190a1c0-0000-7000-8000-0000000000b1'
const ALTEN = '0190a1c0-0000-7000-8000-0000000000b2'
const NICOLAS = '0190a1c0-0000-7000-8000-0000000000c1'
const CALL = '0190a1c0-0000-7000-8000-0000000000e1'
const OPEN = { href: '/api/opportunities', method: 'POST' }

type Sent = { method: string; path: string; body: unknown }

/** The API opens what it is sent, and the test keeps what was sent. */
function theApiOpens() {
  const sent: Sent[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    sent.push({
      method: request.method,
      path: new URL(request.url).pathname,
      body: request.method === 'GET' ? null : await request.json(),
    })
    return Response.json({}, { status: 201 })
  })
  return sent
}

function renderTheDialog(proposed: Proposed) {
  const onClose = vi.fn()
  render(
    <QueryClientProvider client={new QueryClient()}>
      <OpenOpportunityDialog link={OPEN} proposed={proposed} open onClose={onClose} />
    </QueryClientProvider>,
  )
  return onClose
}

const NOTHING_ELSE = { endClientId: null, dailyRate: null, startsOn: null, days: null }

describe('OpenOpportunityDialog', () => {
  it('opens the opportunity named with the organization proposed, by the link it is given', async () => {
    const sent = theApiOpens()
    const onClose = renderTheDialog({ organizations: [{ id: SAFRAN, name: 'Safran SA' }] })

    await userEvent.type(screen.getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(screen.getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([
      {
        method: 'POST',
        path: '/api/opportunities',
        body: {
          name: 'Migration cloud',
          organizationId: SAFRAN,
          interlocutorId: null,
          exchangeId: null,
          ...NOTHING_ELSE,
        },
      },
    ])
  })

  it('proposes the organization and the interlocutor, and opens it from the exchange it is given', async () => {
    const sent = theApiOpens()
    const onClose = renderTheDialog({
      organizations: [{ id: SAFRAN, name: 'Safran SA' }],
      interlocutor: { id: NICOLAS, name: 'Nicolas Bonnet' },
      exchangeId: CALL,
    })

    expect(screen.getByText('Organisation').nextElementSibling).toHaveTextContent(/^Safran SA$/)
    expect(screen.getByText('Interlocuteur').nextElementSibling).toHaveTextContent(/^Nicolas Bonnet$/)
    await userEvent.type(screen.getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(screen.getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent[0]?.body).toEqual({
      name: 'Migration cloud',
      organizationId: SAFRAN,
      interlocutorId: NICOLAS,
      exchangeId: CALL,
      ...NOTHING_ELSE,
    })
  })

  it('lets the member choose among several organizations, the first one by default', async () => {
    const sent = theApiOpens()
    const onClose = renderTheDialog({
      organizations: [
        { id: SAFRAN, name: 'Safran SA' },
        { id: ALTEN, name: 'Alten' },
      ],
    })

    expect(screen.getByRole('radio', { name: 'Safran SA' })).toBeChecked()
    await userEvent.click(screen.getByRole('radio', { name: 'Alten' }))
    await userEvent.type(screen.getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(screen.getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent[0]?.body).toMatchObject({ organizationId: ALTEN })
  })

  it('asks for a name before it opens anything', async () => {
    const sent = theApiOpens()
    renderTheDialog({ organizations: [{ id: SAFRAN, name: 'Safran SA' }] })

    await userEvent.click(screen.getByRole('button', { name: 'Ouvrir l’opportunité' }))

    expect(await screen.findByText('Une opportunité a un nom.')).toBeInTheDocument()
    expect(sent).toEqual([])
  })

  it('says why the API refuses the opportunity, and keeps the dialog open', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          type: 'about:blank',
          title: 'Unprocessable Content',
          status: 422,
          violations: [
            {
              propertyPath: 'interlocutorId',
              title: 'The interlocutor is not a contact of the organization',
              reason: 'notAContactOfTheOrganization',
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const onClose = renderTheDialog({
      organizations: [{ id: SAFRAN, name: 'Safran SA' }],
      interlocutor: { id: NICOLAS, name: 'Nicolas Bonnet' },
    })

    await userEvent.type(screen.getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(screen.getByRole('button', { name: 'Ouvrir l’opportunité' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'L’interlocuteur n’est pas un contact de l’organisation de l’opportunité.',
    )
    expect(onClose).not.toHaveBeenCalled()
  })
})
