import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The sign-in screen (`routes/auth/sign-in.tsx`), as the Filon draws it, on the SPA's routes. */
describe('the sign-in screen', () => {
  it('asks the visitor to sign in', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(await screen.findByRole('heading', { level: 1, name: 'Se connecter' })).toBeInTheDocument()
  })

  it('reassures the visitor that their password stays in their browser', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(
      await screen.findByText('Votre mot de passe ne quitte jamais votre navigateur.'),
    ).toBeInTheDocument()
  })
})
