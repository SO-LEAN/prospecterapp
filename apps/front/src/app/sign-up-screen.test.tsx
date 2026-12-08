import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => null,
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
  },
}))

afterEach(() => {
  vi.resetAllMocks()
})

const THE_SIGN_UP = '019b0000-0000-7000-8000-000000000395'

const answer = (status: number, body?: unknown) =>
  body === undefined
    ? new Response(null, { status })
    : Response.json(body, {
        status,
        headers: status >= 400 ? { 'Content-Type': 'application/problem+json' } : {},
      })

const refusedCode = (reason: string, detail: string) =>
  answer(422, {
    type: 'about:blank',
    title: 'Validation Failed',
    status: 422,
    detail,
    reason,
    violations: [{ propertyPath: 'code', title: detail, reason }],
  })

/** The API answers the sign-up, then the confirmation as told. The test keeps what the page sent, by path. */
function theApiAnswers(confirmation: () => Response = () => answer(204)) {
  const sent: Record<string, unknown> = {}
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const path = new URL(request.url).pathname
    sent[path] = await request.json()
    return path === '/api/sign-ups' ? answer(202, { id: THE_SIGN_UP }) : confirmation()
  })
  return sent
}

async function iSignUp(password = 'a long password', confirmation = password) {
  await userEvent.type(await screen.findByLabelText('Organisation'), 'Atelier Martin')
  await userEvent.type(screen.getByLabelText('E-mail'), 'julie@exemple.fr')
  await userEvent.type(screen.getByLabelText('Mot de passe'), password)
  await userEvent.type(screen.getByLabelText('Confirmer le mot de passe'), confirmation)
  await userEvent.click(screen.getByRole('button', { name: 'Créer mon compte' }))
}

async function iConfirmWith(code: string) {
  await userEvent.type(await screen.findByLabelText('Code reçu par e-mail'), code)
  await userEvent.click(screen.getByRole('button', { name: 'Confirmer mon e-mail' }))
}

/** The screen where a person signs their organization up alone (`routes/auth/sign-up.tsx`). */
describe('the sign-up screen', () => {
  it('opens from the sign-in screen', async () => {
    await renderTheSpaAt('/auth/sign-in')

    await userEvent.click(await screen.findByRole('link', { name: 'Créer un compte' }))

    expect(await screen.findByRole('heading', { level: 1, name: 'Créer un compte' })).toBeInTheDocument()
  })

  it('leads back to the sign-in screen', async () => {
    const router = await renderTheSpaAt('/auth/sign-up')

    await userEvent.click(await screen.findByRole('link', { name: 'Retour à la connexion' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/auth/sign-in'))
  })

  it('signs the organization up, then asks for the code emailed', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp()

    expect(await screen.findByRole('status')).toHaveTextContent(
      'Un code vient d’être envoyé à julie@exemple.fr.',
    )
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveFocus()
    expect(sent['/api/sign-ups']).toEqual({
      corporateName: 'Atelier Martin',
      form: null,
      email: 'julie@exemple.fr',
      password: 'a long password',
    })
  })

  it('says the sign-up awaits its validation once the email is confirmed', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()

    await iConfirmWith(' 123456 ')

    expect(
      await screen.findByRole('heading', { level: 2, name: 'Votre inscription attend sa validation' }),
    ).toBeInTheDocument()
    expect(screen.queryByLabelText('Code reçu par e-mail')).not.toBeInTheDocument()
    expect(sent[`/api/sign-ups/${THE_SIGN_UP}/confirmation`]).toEqual({ code: '123456' })
  })

  it.each([
    ['codeMismatch', 'Ce code n’est pas celui reçu par e-mail.'],
    ['codeExpired', 'Ce code a expiré : inscrivez-vous de nouveau pour en recevoir un autre.'],
  ])('tells a %s on the code, which stays', async (reason, told) => {
    theApiAnswers(() => refusedCode(reason, 'Refused'))
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()

    await iConfirmWith('000000')

    expect(await screen.findByText(told)).toBeInTheDocument()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('000000')
  })

  it('asks for the password twice alike, and long enough, before signing up', async () => {
    theApiAnswers()
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp('short', 'other')

    expect(await screen.findByText('Le mot de passe doit compter au moins 8 caractères.')).toBeInTheDocument()
    expect(screen.getByText('Les deux mots de passe ne correspondent pas.')).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('says the sign-up failed when the API is out of reach, the form kept', async () => {
    theApi.mockRejectedValue(new TypeError('Failed to fetch'))
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp()

    expect(await screen.findByRole('alert')).toHaveTextContent('L’inscription a échoué, réessayez.')
    expect(screen.getByLabelText('Organisation')).toHaveValue('Atelier Martin')
  })
})
