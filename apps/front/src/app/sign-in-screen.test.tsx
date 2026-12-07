import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { theMomentOfTheTest } from '@/test/the-moment-of-the-tests'

const theUserPool = vi.hoisted(() => ({
  signIn: vi.fn<(email: string, password: string) => Promise<void>>(),
}))

vi.mock('@/shared/auth/session', async (importOriginal) => {
  const { session } = await importOriginal<typeof import('@/shared/auth/session')>()
  return { session: { ...session, signIn: theUserPool.signIn } }
})

/** The sign-in screen (`routes/auth/sign-in.tsx`), as the Filon draws it, on the SPA's routes. */
describe('the sign-in screen', () => {
  it('asks the visitor to sign in', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(await screen.findByRole('heading', { level: 1, name: 'Se connecter' })).toBeInTheDocument()
  })

  it("shows Prospecter's brand, its petrol tile and its name, above its card", async () => {
    await renderTheSpaAt('/auth/sign-in')

    await screen.findByRole('heading', { level: 1, name: 'Se connecter' })
    const top = screen.getByRole('main').firstElementChild?.firstElementChild
    expect(top?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(top).toHaveTextContent('Prospecter')
  })

  it("ends with SoLean IT's copyright of the current year", async () => {
    await renderTheSpaAt('/auth/sign-in')

    await screen.findByRole('heading', { level: 1, name: 'Se connecter' })
    const foot = screen.getByRole('contentinfo')
    expect(foot).toHaveTextContent(`© SoLean IT ${theMomentOfTheTest().getFullYear()}`)
    expect(foot.previousElementSibling).toHaveTextContent('Se connecter')
  })

  it('reassures the visitor that their password stays in their browser', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(
      await screen.findByText('Votre mot de passe ne quitte jamais votre navigateur.'),
    ).toBeInTheDocument()
  })

  it('tells a wrong password under the form alone, without a toast', async () => {
    theUserPool.signIn.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Incorrect username or password.',
    })
    await renderTheSpaAt('/auth/sign-in')

    await userEvent.type(await screen.findByLabelText('E-mail'), 'prospector@solean-it.io')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'wrong password')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('E-mail ou mot de passe incorrect.')
    expect(
      screen.queryByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).not.toBeInTheDocument()
  })
})
