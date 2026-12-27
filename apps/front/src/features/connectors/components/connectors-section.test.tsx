import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import { Suspense } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { type Connections, connectionsQuery, type GoogleClient, googleClientQuery } from '../queries'
import { ConnectorsSection } from './connectors-section'

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const THE_CLIENT = '/api/me/organization/clients/google'

const connections = (forAnAdministrator: boolean): Connections => ({
  connections: [],
  _links: {
    self: { href: '/api/me/connections', method: 'GET' },
    check: { href: '/api/me/connections/checks', method: 'POST' },
    connectGoogle: { href: '/api/me/connections/google/authorizations', method: 'POST' },
    ...(forAnAdministrator ? { googleClient: { href: THE_CLIENT, method: 'GET' } } : {}),
  },
})

const theClient: GoogleClient = {
  clientId: 'client-of-solean',
  secretSet: true,
  redirectUri: 'https://prospecter.localhost/settings/connectors/google',
  gmailNotificationEndpoint: 'https://api.prospecter.localhost/api/accounts/an-account/gmail-notifications',
  _links: { self: { href: THE_CLIENT, method: 'GET' }, configure: { href: THE_CLIENT, method: 'PATCH' } },
}

function renderTheSection(forAnAdministrator: boolean) {
  const queryClient = new QueryClient()
  queryClient.setQueryData(connectionsQuery().queryKey, connections(forAnAdministrator))
  queryClient.setQueryData(googleClientQuery().queryKey, theClient)
  render(
    <QueryClientProvider client={queryClient}>
      <Suspense>
        <ConnectorsSection />
      </Suspense>
    </QueryClientProvider>,
  )
}

describe('ConnectorsSection', () => {
  it("lets an administrator configure the account's Google client in its own « Administration » section, below my connection", async () => {
    renderTheSection(true)

    const administration = await screen.findByRole('region', { name: 'Administration' })
    expect(within(administration).getByText('Client Google du compte')).toBeInTheDocument()
    expect(within(administration).getByText('Visible du seul administrateur du compte.')).toBeInTheDocument()
    expect(within(administration).queryByText('Google Agenda')).not.toBeInTheDocument()
    expect(
      screen.getByText('Google Agenda').compareDocumentPosition(administration) &
        Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy()
  })

  it('shows another member neither « Administration » nor the client', async () => {
    renderTheSection(false)

    expect(await screen.findByText('Google Agenda')).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Administration' })).not.toBeInTheDocument()
    expect(screen.queryByText('Client Google du compte')).not.toBeInTheDocument()
  })
})
