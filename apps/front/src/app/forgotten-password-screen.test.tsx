import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'

const theUserPool = vi.hoisted(() => ({
  requestPasswordReset: vi.fn<(email: string) => Promise<void>>(),
  resetPassword: vi.fn<(email: string, code: string, newPassword: string) => Promise<void>>(),
  signInWithCode: vi.fn<(code: string) => Promise<void>>(),
}))

vi.mock('@/shared/auth/session', async (importOriginal) => {
  const { session } = await importOriginal<typeof import('@/shared/auth/session')>()
  return { session: { ...session, ...theUserPool } }
})

beforeEach(() => {
  theUserPool.requestPasswordReset.mockResolvedValue()
  theUserPool.resetPassword.mockResolvedValue()
})

afterEach(() => {
  vi.resetAllMocks()
})

/** The toast a mutation's network failure shows, which this screen replaces with its own message under the form. */
const SERVER_OUT_OF_REACH = 'Impossible de joindre le serveur. Vérifiez votre connexion.'

async function chooseANewPassword(
  code = '654321',
  newPassword = 'a new password',
  confirmation = newPassword,
) {
  await userEvent.type(await screen.findByLabelText('Code reçu par e-mail'), code)
  await userEvent.type(screen.getByLabelText('Nouveau mot de passe'), newPassword)
  await userEvent.type(screen.getByLabelText('Confirmer le nouveau mot de passe'), confirmation)
  await userEvent.click(screen.getByRole('button', { name: 'Changer le mot de passe' }))
}

async function askForACode(email = 'prospector@solean-it.io') {
  await userEvent.type(await screen.findByLabelText('E-mail'), email)
  await userEvent.click(screen.getByRole('button', { name: 'Recevoir un code' }))
}

/** The screen where a member who forgot their password gets a code, then chooses a new one (`routes/auth/forgotten-password.tsx`). */
describe('the forgotten password screen', () => {
  it('opens from the sign-in screen', async () => {
    await renderTheSpaAt('/auth/sign-in')

    await userEvent.click(await screen.findByRole('link', { name: 'Mot de passe oublié\u202f?' }))

    expect(await screen.findByRole('heading', { level: 1, name: 'Mot de passe oublié' })).toBeInTheDocument()
  })

  it('keeps the page the member asked for before signing in', async () => {
    await renderTheSpaAt('/auth/sign-in?returnTo=%2Fcontacts')

    expect(await screen.findByRole('link', { name: 'Mot de passe oublié\u202f?' })).toHaveAttribute(
      'href',
      '/auth/forgotten-password?returnTo=%2Fcontacts',
    )
  })

  it('asks the user pool to email a code to the member, and says where it went', async () => {
    await renderTheSpaAt('/auth/forgotten-password')

    await askForACode()

    expect(theUserPool.requestPasswordReset).toHaveBeenCalledWith('prospector@solean-it.io')
    expect(await screen.findByRole('status')).toHaveTextContent(
      'Si un compte se connecte avec prospector@solean-it.io, un code vient de lui être envoyé.',
    )
  })

  it('tells an email no member signs in with as it tells a member’s', async () => {
    theUserPool.requestPasswordReset.mockRejectedValue({
      code: 'UserNotFoundException',
      message: 'Username/client id combination not found.',
    })
    await renderTheSpaAt('/auth/forgotten-password')

    await askForACode('nobody@solean-it.io')

    expect(await screen.findByRole('status')).toHaveTextContent(
      'Si un compte se connecte avec nobody@solean-it.io, un code vient de lui être envoyé.',
    )
  })

  it.each(['LimitExceededException', 'TooManyRequestsException'])(
    'asks the member to wait once the user pool refuses a code with %s',
    async (code) => {
      theUserPool.requestPasswordReset.mockRejectedValue({ code, message: 'Too many requests' })
      await renderTheSpaAt('/auth/forgotten-password')

      await askForACode()

      expect(await screen.findByRole('alert')).toHaveTextContent(
        'Trop de demandes : réessayez dans quelques minutes.',
      )
      expect(screen.queryByRole('status')).not.toBeInTheDocument()
    },
  )

  it('checks the email before asking for a code', async () => {
    await renderTheSpaAt('/auth/forgotten-password')

    await askForACode('not an email')

    expect(await screen.findByText('Adresse e-mail invalide.')).toBeInTheDocument()
    expect(theUserPool.requestPasswordReset).not.toHaveBeenCalled()
  })

  it('says the code could not be sent when the user pool is out of reach', async () => {
    theUserPool.requestPasswordReset.mockRejectedValue(new TypeError('Failed to fetch'))
    await renderTheSpaAt('/auth/forgotten-password')

    await askForACode()

    expect(await screen.findByRole('alert')).toHaveTextContent('L’envoi du code a échoué, réessayez.')
    expect(screen.queryByText(SERVER_OUT_OF_REACH)).not.toBeInTheDocument()
  })

  it('sets the new password with the code, then opens the page the member asked for, signed in', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => new Response(null, { status: 404 })),
    )
    const router = await renderTheSpaAt('/auth/forgotten-password?returnTo=%2Fbooking%2Fa-code')
    await askForACode()

    await chooseANewPassword()

    expect(theUserPool.resetPassword).toHaveBeenCalledWith(
      'prospector@solean-it.io',
      '654321',
      'a new password',
    )
    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
    vi.unstubAllGlobals()
  })

  it('asks a member who turned their authenticator app on for its code, once the new password is set', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'CodeRequired',
      message: "An authenticator app's code is required",
    })
    theUserPool.signInWithCode.mockResolvedValue()
    const router = await renderTheSpaAt('/auth/forgotten-password?returnTo=%2Fbooking%2Fa-code')
    await askForACode()
    await chooseANewPassword()

    await userEvent.type(await screen.findByLabelText("Code de l'application d'authentification"), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(theUserPool.signInWithCode).toHaveBeenCalledWith('123456')
    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
  })

  it('leads to the sign-in screen once the sign-in with the new password expired', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'CodeRequired',
      message: "An authenticator app's code is required",
    })
    theUserPool.signInWithCode.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Invalid session for the user, session is expired.',
    })
    const router = await renderTheSpaAt('/auth/forgotten-password?returnTo=%2Fcontacts')
    await askForACode()
    await chooseANewPassword()

    await userEvent.type(await screen.findByLabelText("Code de l'application d'authentification"), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    await waitFor(() => expect(router.state.location.href).toBe('/auth/sign-in?returnTo=%2Fcontacts'))
  })

  it('says a wrong code is wrong or expired', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'CodeMismatchException',
      message: 'Invalid verification code provided, please try again.',
    })
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword('000000')

    expect(await screen.findByRole('alert')).toHaveTextContent('Ce code est faux ou périmé.')
  })

  it('offers another code once the code is wrong or expired', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'ExpiredCodeException',
      message: 'Invalid code provided, please request a code again.',
    })
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()
    await chooseANewPassword()

    await userEvent.click(await screen.findByRole('button', { name: 'Recevoir un autre code' }))

    await waitFor(() => expect(theUserPool.requestPasswordReset).toHaveBeenCalledTimes(2))
    expect(theUserPool.requestPasswordReset).toHaveBeenLastCalledWith('prospector@solean-it.io')
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('')
  })

  it('asks for the code before changing the password', async () => {
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword('   ')

    expect(await screen.findByText('Ce champ est obligatoire.')).toBeInTheDocument()
    expect(theUserPool.resetPassword).not.toHaveBeenCalled()
  })

  it('recalls the password rule before sending a password too short, the code kept', async () => {
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword('654321', 'seven c')

    expect(await screen.findByText('Le mot de passe doit compter au moins 8 caractères.')).toBeInTheDocument()
    expect(theUserPool.resetPassword).not.toHaveBeenCalled()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('654321')
  })

  it('refuses two different new passwords before sending them, the code kept', async () => {
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword('654321', 'a new password', 'a new pasword')

    expect(await screen.findByLabelText('Confirmer le nouveau mot de passe')).toHaveAccessibleDescription(
      'Les deux mots de passe ne correspondent pas.',
    )
    expect(theUserPool.resetPassword).not.toHaveBeenCalled()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('654321')
  })

  it('shows the new password and its confirmation on demand, so the member reads them back', async () => {
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await userEvent.click(await screen.findByRole('button', { name: 'Afficher : Nouveau mot de passe' }))
    await userEvent.click(
      screen.getByRole('button', { name: 'Afficher : Confirmer le nouveau mot de passe' }),
    )

    expect(screen.getByLabelText('Nouveau mot de passe')).toHaveAttribute('type', 'text')
    expect(screen.getByLabelText('Confirmer le nouveau mot de passe')).toHaveAttribute('type', 'text')
  })

  it('recalls the password rule when the user pool refuses the new password, the code kept', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'InvalidPasswordException',
      message: 'Password did not conform with policy: Password not long enough',
    })
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword()

    expect(await screen.findByText('Le mot de passe doit compter au moins 8 caractères.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Recevoir un autre code' })).not.toBeInTheDocument()
    expect(screen.getByLabelText('Code reçu par e-mail')).toHaveValue('654321')
  })

  it('says the password could not be changed when the user pool is out of reach', async () => {
    theUserPool.resetPassword.mockRejectedValue(new TypeError('Failed to fetch'))
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Le changement du mot de passe a échoué, réessayez.',
    )
    expect(screen.queryByRole('button', { name: 'Recevoir un autre code' })).not.toBeInTheDocument()
    expect(screen.queryByText(SERVER_OUT_OF_REACH)).not.toBeInTheDocument()
  })

  it('asks the member to wait once they tried too many codes', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'LimitExceededException',
      message: 'Attempt limit exceeded, please try after some time.',
    })
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()

    await chooseANewPassword()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Trop de demandes : réessayez dans quelques minutes.',
    )
  })

  it('tells why another code could not be sent', async () => {
    theUserPool.resetPassword.mockRejectedValue({
      code: 'CodeMismatchException',
      message: 'Invalid verification code provided, please try again.',
    })
    await renderTheSpaAt('/auth/forgotten-password')
    await askForACode()
    await chooseANewPassword('000000')
    theUserPool.requestPasswordReset.mockRejectedValue({
      code: 'LimitExceededException',
      message: 'Attempt limit exceeded, please try after some time.',
    })

    await userEvent.click(await screen.findByRole('button', { name: 'Recevoir un autre code' }))

    expect(await screen.findByText('Trop de demandes : réessayez dans quelques minutes.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Recevoir un autre code' })).toBeInTheDocument()
  })

  it('leads back to the sign-in screen, the page the member asked for kept', async () => {
    const router = await renderTheSpaAt('/auth/forgotten-password?returnTo=%2Fcontacts')

    await userEvent.click(await screen.findByRole('link', { name: 'Retour à la connexion' }))

    await waitFor(() => expect(router.state.location.href).toBe('/auth/sign-in?returnTo=%2Fcontacts'))
  })

  it('never leads outside the SPA', async () => {
    await renderTheSpaAt('/auth/forgotten-password?returnTo=https%3A%2F%2Fanother-site.example')

    expect(await screen.findByRole('link', { name: 'Retour à la connexion' })).toHaveAttribute(
      'href',
      '/auth/sign-in?returnTo=%2F',
    )
  })
})
