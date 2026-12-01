import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { tileOf } from '@/shared/lib/tile'
import { ContactAvatar } from './contact-avatar'

const ADA = '01a231c3-c320-7f30-9dfd-0000000000ad'

describe('ContactAvatar', () => {
  it("shows the contact's initials on their own tile", () => {
    render(<ContactAvatar id={ADA} name="Ada Lovelace" />)

    expect(screen.getByText('AL')).toHaveClass(...tileOf(ADA).split(' '))
  })

  it('keeps their tile when the contact is renamed', () => {
    const { rerender } = render(<ContactAvatar id={ADA} name="Ada Lovelace" />)
    rerender(<ContactAvatar id={ADA} name="Ada King" />)

    expect(screen.getByText('AK')).toHaveClass(...tileOf(ADA).split(' '))
  })
})
