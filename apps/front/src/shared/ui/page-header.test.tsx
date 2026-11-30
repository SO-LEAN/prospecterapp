import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { PageHeader } from './page-header'

describe('PageHeader', () => {
  it('titles the page in Inter Display, at the title size', () => {
    render(<PageHeader title="Bonjour Michel" />)

    expect(screen.getByRole('heading', { level: 1, name: 'Bonjour Michel' })).toHaveClass(
      'font-display',
      'text-title',
    )
  })

  it('wraps its actions onto the next line rather than past the screen’s edge', () => {
    render(
      <PageHeader
        title="Ada Lovelace"
        actions={
          <>
            <button type="button">Noter</button>
            <button type="button">Planifier</button>
          </>
        }
      />,
    )

    expect(screen.getByRole('button', { name: 'Noter' }).parentElement).toHaveClass('flex-wrap')
  })
})
