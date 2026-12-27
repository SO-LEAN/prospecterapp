import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { Field } from '@/shared/ui/form/field'
import { PasswordInput } from './password-input'

function renderThePasswordField() {
  render(
    <Field label="Nouveau mot de passe">
      <PasswordInput label="Nouveau mot de passe" defaultValue="a secret" />
    </Field>,
  )
}

describe('PasswordInput', () => {
  it('shows what was typed once the member asks for it', async () => {
    renderThePasswordField()

    await userEvent.click(screen.getByRole('button', { name: 'Afficher : Nouveau mot de passe' }))

    expect(screen.getByLabelText('Nouveau mot de passe')).toHaveAttribute('type', 'text')
  })

  it('hides it again once the member asks for it', async () => {
    renderThePasswordField()
    await userEvent.click(screen.getByRole('button', { name: 'Afficher : Nouveau mot de passe' }))

    await userEvent.click(screen.getByRole('button', { name: 'Masquer : Nouveau mot de passe' }))

    expect(screen.getByLabelText('Nouveau mot de passe')).toHaveAttribute('type', 'password')
    expect(screen.getByRole('button', { name: 'Afficher : Nouveau mot de passe' })).toBeInTheDocument()
  })
})
