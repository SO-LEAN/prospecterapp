import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { FilterToggle } from './filter-toggle'

describe('FilterToggle', () => {
  it('marks a pressed filter with a check, so that the colour never speaks alone', () => {
    render(
      <FilterToggle pressed onPressedChange={() => {}}>
        Contactée
      </FilterToggle>,
    )

    expect(
      screen.getByRole('button', { name: 'Contactée', pressed: true }).querySelector('.lucide-check'),
    ).not.toBeNull()
  })

  it('shows no check on a filter left idle', () => {
    render(
      <FilterToggle pressed={false} onPressedChange={() => {}}>
        Contactée
      </FilterToggle>,
    )

    expect(
      screen.getByRole('button', { name: 'Contactée', pressed: false }).querySelector('.lucide-check'),
    ).toBeNull()
  })

  it('draws a pressed filter with the primary stroke on the accent, in both themes', () => {
    render(
      <FilterToggle pressed onPressedChange={() => {}}>
        Contactée
      </FilterToggle>,
    )

    expect(screen.getByRole('button', { name: 'Contactée' })).toHaveClass(
      'aria-pressed:border-primary',
      'aria-pressed:bg-accent',
      'aria-pressed:text-accent-foreground',
      'dark:aria-pressed:border-primary',
      'dark:aria-pressed:bg-accent',
    )
  })

  it('turns an idle filter on when pressed', async () => {
    const onPressedChange = vi.fn()
    render(
      <FilterToggle pressed={false} onPressedChange={onPressedChange}>
        Contactée
      </FilterToggle>,
    )

    await userEvent.setup().click(screen.getByRole('button', { name: 'Contactée' }))

    expect(onPressedChange).toHaveBeenCalledExactlyOnceWith(true)
  })

  it('turns a pressed filter off when pressed again', async () => {
    const onPressedChange = vi.fn()
    render(
      <FilterToggle pressed onPressedChange={onPressedChange}>
        Contactée
      </FilterToggle>,
    )

    await userEvent.setup().click(screen.getByRole('button', { name: 'Contactée' }))

    expect(onPressedChange).toHaveBeenCalledExactlyOnceWith(false)
  })

  it('takes the small size of a row of filters', () => {
    render(
      <FilterToggle pressed={false} onPressedChange={() => {}} size="sm">
        Contactée
      </FilterToggle>,
    )

    expect(screen.getByRole('button', { name: 'Contactée' })).toHaveAttribute('data-size', 'sm')
  })
})
