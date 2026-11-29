import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { Detail } from './detail'
import { EditableSection } from './editable-section'

function renderThePhoneNumber({ editable }: { editable: boolean }) {
  render(
    <EditableSection title="Coordonnées" editable={editable} editor={() => <form aria-label="L’éditeur" />}>
      <Detail label="Téléphone" invitation="Ajouter un téléphone">
        {null}
      </Detail>
    </EditableSection>,
  )
  return userEvent.setup()
}

describe('Detail', () => {
  it('invites the member to add an empty value, instead of saying it is not provided', () => {
    renderThePhoneNumber({ editable: true })

    expect(screen.getByRole('button', { name: 'Ajouter un téléphone' })).toBeInTheDocument()
    expect(screen.queryByText('Non renseigné')).not.toBeInTheDocument()
  })

  it('opens its section’s editor from the invitation', async () => {
    const user = renderThePhoneNumber({ editable: true })

    await user.click(screen.getByRole('button', { name: 'Ajouter un téléphone' }))

    expect(screen.getByRole('form', { name: 'L’éditeur' })).toBeInTheDocument()
  })

  it('shows only a discreet dash when its section offers no editing', () => {
    renderThePhoneNumber({ editable: false })

    expect(screen.queryByRole('button', { name: 'Ajouter un téléphone' })).not.toBeInTheDocument()
    expect(screen.getByText('—')).toHaveAttribute('aria-hidden')
    expect(screen.getByText('Non renseigné')).toHaveClass('sr-only')
  })

  it('shows only a dash for an empty value that has no invitation', () => {
    render(
      <EditableSection title="Coordonnées" editable editor={() => null}>
        <Detail label="Langue">{null}</Detail>
      </EditableSection>,
    )

    expect(screen.getByText('—')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Ajouter/ })).not.toBeInTheDocument()
  })
})
