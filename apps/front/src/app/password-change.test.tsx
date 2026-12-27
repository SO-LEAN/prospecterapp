import { act, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Réglages › Connexion »: a member changes their password, proving the current one to the user pool. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theUserPool = vi.hoisted(() => ({
  changePassword: vi.fn<(current: string, next: string) => Promise<void>>(),
}))

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
    authenticatorAppIsOn: async () => false,
    changePassword: theUserPool.changePassword,
  },
}))

const link = (href: string, method: string) => ({ href, method })

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me', 'GET') },
}

const noConnection = { connections: [], _links: { self: link('/api/me/connections', 'GET') } }

const mySignIn = { loginEmail: 'grace@babbage.example', _links: { self: link('/api/me/sign-in', 'GET') } }

function theApiAnswers() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/sign-in': mySignIn,
      '/api/me/connections': noConnection,
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

async function openThePasswordForm() {
  await renderTheSpaAt('/settings/sign-in')
  await screen.findByText(mySignIn.loginEmail)
  await userEvent.click(screen.getByRole('button', { name: /^Modifier\s:\sMot de passe$/ }))
}

async function changeMyPassword(current: string, next: string, confirmation = next) {
  await openThePasswordForm()
  if (current) await userEvent.type(screen.getByLabelText('Mot de passe actuel'), current)
  await userEvent.type(screen.getByLabelText('Nouveau mot de passe'), next)
  await userEvent.type(screen.getByLabelText('Confirmer le nouveau mot de passe'), confirmation)
  await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
}

describe('changing my password', () => {
  beforeEach(() => {
    theApiAnswers()
    theUserPool.changePassword.mockResolvedValue()
  })

  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
    theUserPool.changePassword.mockReset()
  })

  it('changes it with my current password, and says so', async () => {
    await changeMyPassword('my current password', 'my new password')

    expect(await screen.findByText('Modification enregistrée')).toBeInTheDocument()
    expect(theUserPool.changePassword).toHaveBeenCalledWith('my current password', 'my new password')
    expect(screen.queryByLabelText('Mot de passe actuel')).not.toBeInTheDocument()
  })

  it('refuses a wrong current password on its field, the form still open', async () => {
    theUserPool.changePassword.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Incorrect username or password.',
    })

    await changeMyPassword('a wrong password', 'my new password')

    expect(await screen.findByLabelText('Mot de passe actuel')).toHaveAccessibleDescription(
      'Ce n’est pas votre mot de passe actuel.',
    )
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    expect(screen.queryByText('Modification enregistrée')).not.toBeInTheDocument()
  })

  it('asks to wait after too many wrong current passwords, above the form', async () => {
    theUserPool.changePassword.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Password attempts exceeded',
    })

    await changeMyPassword('a wrong password', 'my new password')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Trop de tentatives échouées : réessayez dans une minute.',
    )
    expect(screen.getByLabelText('Mot de passe actuel')).not.toHaveAccessibleDescription()
  })

  it('recalls the password rule on the new password when the user pool refuses it', async () => {
    theUserPool.changePassword.mockRejectedValue({
      code: 'InvalidPasswordException',
      message: 'Password does not conform to policy',
    })

    await changeMyPassword('my current password', 'my new password')

    expect(await screen.findByLabelText('Nouveau mot de passe')).toHaveAccessibleDescription(
      'Le mot de passe doit compter au moins 8 caractères.',
    )
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('says the change failed when the user pool cannot be reached, in the form alone', async () => {
    theUserPool.changePassword.mockRejectedValue(new TypeError('Failed to fetch'))

    await changeMyPassword('my current password', 'my new password')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Le changement du mot de passe a échoué, réessayez.',
    )
    expect(
      screen.queryByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).not.toBeInTheDocument()
  })

  it('refuses two different new passwords before reaching the user pool, my current password kept', async () => {
    await changeMyPassword('my current password', 'my new password', 'my new pasword')

    expect(await screen.findByLabelText('Confirmer le nouveau mot de passe')).toHaveAccessibleDescription(
      'Les deux mots de passe ne correspondent pas.',
    )
    expect(theUserPool.changePassword).not.toHaveBeenCalled()
    expect(screen.getByLabelText('Mot de passe actuel')).toHaveValue('my current password')
  })

  it.each(['Mot de passe actuel', 'Nouveau mot de passe', 'Confirmer le nouveau mot de passe'])(
    'shows « %s » on demand, so I read it back',
    async (field) => {
      await openThePasswordForm()

      await userEvent.click(screen.getByRole('button', { name: `Afficher : ${field}` }))

      expect(screen.getByLabelText(field)).toHaveAttribute('type', 'text')
    },
  )

  it('asks for my current password before reaching the user pool', async () => {
    await changeMyPassword('', 'my new password')

    expect(await screen.findByLabelText('Mot de passe actuel')).toHaveAccessibleDescription(
      'Ce champ est obligatoire.',
    )
    expect(theUserPool.changePassword).not.toHaveBeenCalled()
  })

  it('recalls the password rule on a new password too short, before reaching the user pool', async () => {
    await changeMyPassword('my current password', 'short')

    expect(await screen.findByLabelText('Nouveau mot de passe')).toHaveAccessibleDescription(
      'Le mot de passe doit compter au moins 8 caractères.',
    )
    expect(theUserPool.changePassword).not.toHaveBeenCalled()
  })
})
