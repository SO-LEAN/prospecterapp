import { screen } from '@testing-library/react'
import { expect } from 'vitest'

/** What lays out the open form's fields, under its refusals and above its buttons. */
function theFieldsOfTheOpenForm(): HTMLElement | null {
  const form = screen.getByRole('button', { name: 'Enregistrer' }).closest('form')
  return form?.querySelector('label')?.closest<HTMLElement>('form > *') ?? null
}

function columnClassesOf(element: HTMLElement | null): string[] {
  return [...(element?.classList ?? [])].filter((name) => name.includes('grid-cols-'))
}

export function expectTheFieldsInTwoColumnsFromASmallScreen() {
  const fields = theFieldsOfTheOpenForm()
  expect(fields).toHaveClass('grid')
  expect(columnClassesOf(fields)).toEqual(['grid-cols-1', 'sm:grid-cols-2'])
}

/** A column of fields, not a grid: a field that spans two columns of a grid would add a second one. */
export function expectTheFieldsInOneColumn() {
  const fields = theFieldsOfTheOpenForm()
  expect(fields).toHaveClass('flex', 'flex-col')
  expect(fields).not.toHaveClass('grid')
}
