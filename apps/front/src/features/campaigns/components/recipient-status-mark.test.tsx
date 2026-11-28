import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { RecipientStatusMark } from './recipient-status-mark'

describe('RecipientStatusMark', () => {
  it('leaves a recipient to handle without a badge, the default state saying nothing', () => {
    const { container } = render(<RecipientStatusMark status="pending" missed={false} />)

    expect(container).toBeEmptyDOMElement()
  })

  it('marks a processed recipient « Traité » with a check, in the soft success tint', () => {
    render(<RecipientStatusMark status="processed" missed={false} />)

    const badge = screen.getByText('Traité')
    expect(badge.querySelector('.lucide-check')).toBeInTheDocument()
    expect(badge).toHaveClass('bg-success/10', 'text-success')
  })

  it('marks a recipient processed by a missed exchange « Manqué » with a cross, on a quiet surface', () => {
    render(<RecipientStatusMark status="processed" missed />)

    const badge = screen.getByText('Manqué')
    expect(badge.querySelector('.lucide-x')).toBeInTheDocument()
    expect(badge).toHaveClass('bg-secondary')
    expect(badge).not.toHaveClass('text-success')
  })

  it('marks a dismissed recipient « Écarté » with a ban sign, in muted text without a fill', () => {
    render(<RecipientStatusMark status="dismissed" missed={false} />)

    const badge = screen.getByText('Écarté')
    expect(badge.querySelector('.lucide-ban')).toBeInTheDocument()
    expect(badge).toHaveClass('text-muted-foreground')
    expect(badge).not.toHaveClass('bg-secondary')
  })

  it('marks a recipient erased before being handled « Plus à traiter », in muted text with a dash', () => {
    render(<RecipientStatusMark status="erased" missed={false} />)

    const badge = screen.getByText('Plus à traiter')
    expect(badge.querySelector('.lucide-minus')).toBeInTheDocument()
    expect(badge).toHaveClass('text-muted-foreground')
  })
})
