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

/** The toast a mutation's network failure shows, which this screen replaces with its own message under the form. */
const SERVER_OUT_OF_REACH = 'Impossible de joindre le serveur. Vérifiez votre connexion.'

/** A refusal of the whole request, which no field holds, and whose reason the screen does not word. */
const unplacedRefusal = () => ({
  type: 'about:blank',
  title: 'Validation Failed',
  status: 422,
  detail: 'Something new',
  reason: 'somethingNew',
  violations: [{ propertyPath: '', title: 'Something new', reason: 'somethingNew' }],
})

/** The API answers the sign-up, then the confirmation as told. The test keeps what the page sent, by path. */
function theApiAnswers(confirmation: () => Response | Promise<Response> = () => answer(204)) {
  const sent: Record<string, unknown> = {}
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const path = new URL(request.url).pathname
    sent[path] = await request.json()
    return path === '/api/sign-ups' ? answer(202, { id: THE_SIGN_UP }) : confirmation()
  })
  return sent
}

type SignUp = { corporateName: string; email: string; password: string; confirmation: string }

const A_SIGN_UP: SignUp = {
  corporateName: 'Atelier Martin',
  email: 'julie@exemple.fr',
  password: 'a long password',
  confirmation: 'a long password',
}

/** Types each field given, leaving an empty one untouched. */
async function typeIn(label: string, value: string) {
  if (value !== '') {
    await userEvent.type(screen.getByLabelText(label), value)
  }
}

async function iSignUp(changed: Partial<SignUp> = {}) {
  const { corporateName, email, password, confirmation } = { ...A_SIGN_UP, ...changed }
  await screen.findByLabelText('Organisation')
  await typeIn('Organisation', corporateName)
  await typeIn('E-mail', email)
  await typeIn('Mot de passe', password)
  await typeIn('Confirmer le mot de passe', confirmation)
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
    expect(screen.getByText('Inscrivez votre organisation, puis confirmez votre e-mail.')).toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('leads back to the sign-in screen', async () => {
    const router = await renderTheSpaAt('/auth/sign-up')

    expect(await screen.findByRole('link', { name: 'Retour à la connexion' })).toHaveAttribute(
      'href',
      '/auth/sign-in?returnTo=%2F',
    )
    await userEvent.click(screen.getByRole('link', { name: 'Retour à la connexion' }))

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
    expect(screen.queryByLabelText('Organisation')).not.toBeInTheDocument()
    expect(screen.queryByRole('heading', { level: 2 })).not.toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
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
    expect(
      screen.getByText('Vous pourrez vous connecter dès que votre compte sera ouvert.'),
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
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it.each([
    ['no corporate name', { corporateName: '' }, 'Organisation', 'Ce champ est obligatoire.'],
    ['an invalid email', { email: 'not an email' }, 'E-mail', 'Adresse e-mail invalide.'],
    [
      'a password too short',
      { password: 'short', confirmation: 'short' },
      'Mot de passe',
      'Le mot de passe doit compter au moins 8 caractères.',
    ],
    [
      'two passwords that differ',
      { confirmation: 'another password' },
      'Confirmer le mot de passe',
      'Les deux mots de passe ne correspondent pas.',
    ],
  ] as const)('refuses %s on its field before signing up', async (_, changed, field, told) => {
    theApiAnswers()
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp(changed)

    expect(await screen.findByText(told)).toBeInTheDocument()
    expect(screen.getByLabelText(field)).toHaveAttribute('aria-invalid', 'true')
    expect(theApi).not.toHaveBeenCalled()
  })

  it('refuses no code on its field before confirming', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()
    await screen.findByLabelText('Code reçu par e-mail')

    await userEvent.click(screen.getByRole('button', { name: 'Confirmer mon e-mail' }))

    expect(await screen.findByText('Ce champ est obligatoire.')).toBeInTheDocument()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveAttribute('aria-invalid', 'true')
    expect(Object.keys(sent)).toEqual(['/api/sign-ups'])
  })

  it('tells the API’s refusal of a field on that field, the form kept', async () => {
    theApi.mockResolvedValue(
      answer(422, {
        type: 'about:blank',
        title: 'Validation Failed',
        status: 422,
        detail: "A sign-up needs its organization's corporate name",
        reason: 'signUpWithoutCorporateName',
        violations: [
          {
            propertyPath: 'corporateName',
            title: "A sign-up needs its organization's corporate name",
            reason: 'signUpWithoutCorporateName',
          },
        ],
      }),
    )
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp()

    expect(await screen.findByText('Indiquez la raison sociale de votre organisation.')).toBeInTheDocument()
    expect(screen.getByLabelText('Organisation')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByLabelText('Organisation')).toHaveValue('Atelier Martin')
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('says the sign-up failed when the API is out of reach, the form kept', async () => {
    theApi.mockRejectedValue(new TypeError('Failed to fetch'))
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp()

    expect(await screen.findByRole('alert')).toHaveTextContent('L’inscription a échoué, réessayez.')
    expect(screen.getByLabelText('Organisation')).toHaveValue('Atelier Martin')
    expect(screen.queryByText(SERVER_OUT_OF_REACH)).not.toBeInTheDocument()
  })

  it('says the confirmation failed when the API is out of reach, the code kept', async () => {
    theApiAnswers(() => {
      throw new TypeError('Failed to fetch')
    })
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()

    await iConfirmWith('123456')

    expect(await screen.findByRole('alert')).toHaveTextContent('L’inscription a échoué, réessayez.')
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('123456')
    expect(screen.queryByText(SERVER_OUT_OF_REACH)).not.toBeInTheDocument()
  })

  it('says the sign-up failed for a refusal it cannot place on a field', async () => {
    theApi.mockResolvedValue(answer(422, unplacedRefusal()))
    await renderTheSpaAt('/auth/sign-up')

    await iSignUp()

    expect(await screen.findByRole('alert')).toHaveTextContent('L’inscription a échoué, réessayez.')
  })

  it('says the confirmation failed for a refusal it cannot place on the code', async () => {
    theApiAnswers(() => answer(422, unplacedRefusal()))
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()

    await iConfirmWith('123456')

    expect(await screen.findByRole('alert')).toHaveTextContent('L’inscription a échoué, réessayez.')
  })

  it('clears its refusal and says it signs up while it tries again', async () => {
    theApi.mockRejectedValueOnce(new TypeError('Failed to fetch'))
    theApi.mockReturnValueOnce(new Promise<Response>(() => {}))
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()
    await screen.findByRole('alert')

    await userEvent.click(screen.getByRole('button', { name: 'Créer mon compte' }))

    expect(await screen.findByRole('button', { name: 'Inscription…' })).toBeDisabled()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('clears its refusal and says it checks the code while it tries again', async () => {
    let confirmations = 0
    theApiAnswers(() => {
      confirmations += 1
      if (confirmations === 1) {
        throw new TypeError('Failed to fetch')
      }
      return new Promise<Response>(() => {})
    })
    await renderTheSpaAt('/auth/sign-up')
    await iSignUp()
    await iConfirmWith('123456')
    await screen.findByRole('alert')

    await userEvent.click(screen.getByRole('button', { name: 'Confirmer mon e-mail' }))

    expect(await screen.findByRole('button', { name: 'Vérification…' })).toBeDisabled()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('names the button that shows each password after its field', async () => {
    await renderTheSpaAt('/auth/sign-up')

    expect(await screen.findByRole('button', { name: /^Afficher\s: Mot de passe$/ })).toBeInTheDocument()
    expect(
      screen.getByRole('button', { name: /^Afficher\s: Confirmer le mot de passe$/ }),
    ).toBeInTheDocument()
  })
})
