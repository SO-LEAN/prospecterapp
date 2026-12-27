import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '../mutations'
import { accountQuery } from '../queries'
import { CompleteMyProfileForm } from './complete-my-profile-form'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const LOGIN_EMAIL = 'ada@babbage.test'

const anEmptyProfile: Account = {
  name: { firstName: null, lastName: null },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    changeMyName: { href: '/api/me/name', method: 'PATCH' },
    changeMyContactDetails: { href: '/api/me/contact-details', method: 'PATCH' },
  },
}

const completed = (firstName: string, lastName: string): Account => ({
  ...anEmptyProfile,
  name: { firstName, lastName },
  contactDetails: { ...anEmptyProfile.contactDetails, email: LOGIN_EMAIL },
})

function renderTheForm(account = anEmptyProfile) {
  const queryClient = new QueryClient()
  const onCompleted = vi.fn()
  render(
    <QueryClientProvider client={queryClient}>
      <CompleteMyProfileForm account={account} onCompleted={onCompleted} />
    </QueryClientProvider>,
  )

  return { user: userEvent.setup(), queryClient, onCompleted }
}

async function fillInMyName(user: ReturnType<typeof userEvent.setup>) {
  await user.type(screen.getByLabelText('Prénom'), 'Ada')
  await user.type(screen.getByLabelText('Nom'), 'Lovelace')
}

const sent = (call: number) => {
  const request = theApi.mock.calls[call]?.[0] as Request

  return { path: new URL(request.url).pathname, method: request.method, body: request.clone().json() }
}

afterEach(() => {
  theApi.mockReset()
})

describe('CompleteMyProfileForm', () => {
  it('asks only for the name: the profile already has the email the member signs in with', () => {
    renderTheForm()

    expect(screen.getByLabelText('Prénom')).toHaveValue('')
    expect(screen.getByLabelText('Nom')).toHaveValue('')
    expect(screen.queryByLabelText('E-mail')).not.toBeInTheDocument()
  })

  it('asks for the first name and the name', async () => {
    const { user } = renderTheForm()

    await user.click(screen.getByRole('button', { name: 'Continuer' }))

    expect(screen.getByLabelText('Prénom')).toHaveAccessibleDescription('Ce champ est obligatoire.')
    expect(screen.getByLabelText('Nom')).toHaveAccessibleDescription('Ce champ est obligatoire.')
    expect(theApi).not.toHaveBeenCalled()
  })

  it('gives the profile the name by the account’s link, and goes on', async () => {
    theApi.mockResolvedValueOnce(Response.json(completed('Ada', 'Lovelace')))
    const { user, queryClient, onCompleted } = renderTheForm()

    await fillInMyName(user)
    await user.click(screen.getByRole('button', { name: 'Continuer' }))

    await waitFor(() => expect(onCompleted).toHaveBeenCalled())
    expect(theApi).toHaveBeenCalledTimes(1)
    expect(sent(0)).toMatchObject({ path: '/api/me/name', method: 'PATCH' })
    await expect(sent(0).body).resolves.toEqual({ firstName: 'Ada', lastName: 'Lovelace' })
    expect(queryClient.getQueryData<Account>(accountQuery().queryKey)?.name).toEqual({
      firstName: 'Ada',
      lastName: 'Lovelace',
    })
  })
})
