import { screen } from '@testing-library/react'
import { expect } from 'vitest'

const ONE_COLUMN = 'grid-cols-1'

/** The grid that lays out the open form's fields, under its refusals and above its buttons. */
function theFieldsOfTheOpenForm(): HTMLElement | null {
  const form = screen.getByRole('button', { name: 'Enregistrer' }).closest('form')
  return form?.querySelector<HTMLElement>(':scope > .grid') ?? null
}

function columnClassesOf(element: HTMLElement | null): string[] {
  return [...(element?.classList ?? [])].filter((name) => name.includes('grid-cols-'))
}

export function expectTheFieldsInTwoColumnsFromASmallScreen() {
  expect(columnClassesOf(theFieldsOfTheOpenForm())).toEqual([ONE_COLUMN, 'sm:grid-cols-2'])
}

export function expectTheFieldsInOneColumn() {
  expect(columnClassesOf(theFieldsOfTheOpenForm())).toEqual([ONE_COLUMN])
}
