import { act, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it } from 'vitest'
import { usePreferences } from '@/shared/stores/preferences'
import { SchoolZonesSection } from './school-zones-section'

afterEach(() => act(() => usePreferences.setState({ schoolZones: ['B'] })))

describe('SchoolZonesSection', () => {
  it('shows zone B’s school holidays by default, zones A and C left out', () => {
    render(<SchoolZonesSection />)

    expect(screen.getByRole('checkbox', { name: /Zone A/ })).not.toBeChecked()
    expect(screen.getByRole('checkbox', { name: /Zone B/ })).toBeChecked()
    expect(screen.getByRole('checkbox', { name: /Zone C/ })).not.toBeChecked()
  })

  it('names each zone’s académies', () => {
    render(<SchoolZonesSection />)

    expect(screen.getByRole('checkbox', { name: 'Zone C' })).toHaveAccessibleDescription(
      'Créteil, Montpellier, Paris, Toulouse, Versailles',
    )
  })

  it('adds a zone checked to the zones shown, in the zones’ order', async () => {
    render(<SchoolZonesSection />)

    await userEvent.click(screen.getByRole('checkbox', { name: /Zone A/ }))

    expect(usePreferences.getState().schoolZones).toEqual(['A', 'B'])
    expect(screen.getByRole('checkbox', { name: /Zone A/ })).toBeChecked()
  })

  it('keeps the zones on this device', async () => {
    render(<SchoolZonesSection />)

    await userEvent.click(screen.getByRole('checkbox', { name: /Zone C/ }))

    expect(JSON.parse(localStorage.getItem('prospecter-preferences') ?? '{}').state.schoolZones).toEqual([
      'B',
      'C',
    ])
  })

  it('takes a zone unchecked out of the zones shown', async () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'B', 'C'] }))
    render(<SchoolZonesSection />)

    await userEvent.click(screen.getByRole('checkbox', { name: /Zone B/ }))

    expect(usePreferences.getState().schoolZones).toEqual(['A', 'C'])
    expect(screen.getByRole('checkbox', { name: /Zone B/ })).not.toBeChecked()
  })
})
