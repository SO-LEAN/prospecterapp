import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Suspense } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { accountQuery, signInQuery } from '../queries'
import { EmailSection } from './account-sections'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

const mySignIn = {
  loginEmail: 'ada@solean-it.test',
  _links: {
    self: { href: '/api/me/sign-in', method: 'GET' },
    requestMyEmailChange: { href: '/api/me/sign-in/email-change', method: 'POST' },
    confirmMyEmailChange: { href: '/api/me/sign-in/email-change/confirmation', method: 'POST' },
  },
}

let theCache: QueryClient

function renderMyEmail() {
  theCache = new QueryClient({ defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } } })
  theCache.setQueryData(signInQuery().queryKey, mySignIn)
  render(
    <QueryClientProvider client={theCache}>
      <Suspense>
        <EmailSection />
      </Suspense>
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

/** Each command sent, as the API reads it. */
async function theCommandsSent() {
  return Promise.all(
    theApi.mock.calls.map(async ([request]) => {
      const sent = request as Request
      return { path: new URL(sent.url).pathname, method: sent.method, body: await sent.clone().json() }
    }),
  )
}

const refusal = (field: string, reason: string) =>
  Response.json(
    {
      title: 'Validation Failed',
      status: 422,
      detail: reason,
      reason,
      violations: [{ propertyPath: field, title: reason, reason }],
    },
    { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
  )

async function askForANewEmail(user: ReturnType<typeof userEvent.setup>, email: string) {
  await user.click(screen.getByRole('button', { name: /^Modifier\s:\sE-mail$/ }))
  await user.type(screen.getByLabelText(/^Nouvel e-mail/), email)
  await user.click(screen.getByRole('button', { name: 'Recevoir un code' }))
}

describe('my email', () => {
  it('shows the one email I sign in with, which my colleagues see', async () => {
    renderMyEmail()

    expect(await screen.findByText('ada@solean-it.test')).toBeInTheDocument()
    expect(screen.getByText('E-mail', { selector: 'span' }).nextElementSibling).toHaveTextContent(
      'ada@solean-it.test',
    )
    expect(
      screen.getByText('C’est l’e-mail avec lequel vous vous connectez, et celui que vos collègues voient.'),
    ).toBeInTheDocument()
  })

  it('sends a code to my new email, and asks for it', async () => {
    theApi.mockResolvedValueOnce(Response.json(mySignIn, { status: 202 }))
    const user = renderMyEmail()

    await askForANewEmail(user, 'ada@lovelace.test')

    expect(await screen.findByText(/Un code a été envoyé à ada@lovelace\.test/)).toBeInTheDocument()
    expect(screen.getByLabelText(/^Code reçu/)).toHaveValue('')
    expect(await theCommandsSent()).toEqual([
      { path: '/api/me/sign-in/email-change', method: 'POST', body: { email: 'ada@lovelace.test' } },
    ])
  })

  it('closes when I cancel before asking for a code', async () => {
    const user = renderMyEmail()

    await user.click(await screen.findByRole('button', { name: /^Modifier\s:\sE-mail$/ }))
    await user.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(screen.queryByLabelText(/^Nouvel e-mail/)).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: /^Modifier\s:\sE-mail$/ })).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('asks for a valid email, and sends nothing until then', async () => {
    const user = renderMyEmail()

    await askForANewEmail(user, 'ada')

    expect(await screen.findByLabelText(/^Nouvel e-mail/)).toHaveAccessibleDescription(
      'Adresse e-mail invalide.',
    )
    expect(theApi).not.toHaveBeenCalled()
  })

  it('shows on the email field that another member signs in with it, and asks for no code', async () => {
    theApi.mockResolvedValueOnce(refusal('email', 'loginEmailTaken'))
    const user = renderMyEmail()

    await askForANewEmail(user, 'grace@solean-it.test')

    await waitFor(() =>
      expect(screen.getByLabelText(/^Nouvel e-mail/)).toHaveAccessibleDescription(
        'Cette adresse e-mail de connexion est déjà utilisée.',
      ),
    )
    expect(screen.queryByLabelText(/^Code reçu/)).not.toBeInTheDocument()
  })

  it('signs me in with my new email once I give its code, and reads my profile again', async () => {
    theApi
      .mockResolvedValueOnce(Response.json(mySignIn, { status: 202 }))
      .mockResolvedValueOnce(Response.json({ ...mySignIn, loginEmail: 'ada@lovelace.test' }))
    const user = renderMyEmail()
    theCache.setQueryData(accountQuery().queryKey, { name: 'my account as it was' })

    await askForANewEmail(user, 'ada@lovelace.test')
    await user.type(await screen.findByLabelText(/^Code reçu/), ' 123456 ')
    await user.click(screen.getByRole('button', { name: 'Confirmer' }))

    await waitFor(() =>
      expect(theCache.getQueryData(signInQuery().queryKey)).toMatchObject({
        loginEmail: 'ada@lovelace.test',
      }),
    )
    expect(theCache.getQueryState(accountQuery().queryKey)?.isInvalidated).toBe(true)
    expect(await theCommandsSent()).toEqual([
      { path: '/api/me/sign-in/email-change', method: 'POST', body: { email: 'ada@lovelace.test' } },
      { path: '/api/me/sign-in/email-change/confirmation', method: 'POST', body: { code: '123456' } },
    ])
    expect(await screen.findByText('ada@lovelace.test')).toBeInTheDocument()
    expect(screen.queryByLabelText(/^Code reçu/)).not.toBeInTheDocument()
  })

  it('asks for the code, and sends none until I give it', async () => {
    theApi.mockResolvedValueOnce(Response.json(mySignIn, { status: 202 }))
    const user = renderMyEmail()

    await askForANewEmail(user, 'ada@lovelace.test')
    await user.type(await screen.findByLabelText(/^Code reçu/), '   ')
    await user.click(screen.getByRole('button', { name: 'Confirmer' }))

    expect(await screen.findByLabelText(/^Code reçu/)).toHaveAccessibleDescription(
      'Ce champ est obligatoire.',
    )
    expect(theApi).toHaveBeenCalledTimes(1)
  })

  it('shows on the code field that the code is not the one sent, and keeps my email as it is', async () => {
    theApi
      .mockResolvedValueOnce(Response.json(mySignIn, { status: 202 }))
      .mockResolvedValueOnce(refusal('code', 'codeMismatch'))
    const user = renderMyEmail()

    await askForANewEmail(user, 'ada@lovelace.test')
    await user.type(await screen.findByLabelText(/^Code reçu/), '000000')
    await user.click(screen.getByRole('button', { name: 'Confirmer' }))

    await waitFor(() =>
      expect(screen.getByLabelText(/^Code reçu/)).toHaveAccessibleDescription(
        'Ce code n’est pas celui reçu par e-mail.',
      ),
    )
    expect(screen.getByLabelText(/^Code reçu/)).toHaveValue('000000')
    expect(theCache.getQueryData(signInQuery().queryKey)).toMatchObject({ loginEmail: 'ada@solean-it.test' })
  })
})
