import { screen } from '@testing-library/react'
import { expect } from 'vitest'

export function expectEachLabelBesideItsInvitation(pairs: ReadonlyArray<readonly [string, string]>) {
  for (const [label, invitation] of pairs) {
    const value = screen.getByText(label, { selector: 'span' }).nextElementSibling
    expect(value).toContainElement(screen.getByRole('button', { name: invitation }))
  }
}
