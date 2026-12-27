import { screen } from '@testing-library/react'

export function cardTitled(title: string) {
  const card = screen
    .getByText(title, { selector: '[data-slot="card-title"]' })
    .closest<HTMLElement>('[data-slot="card"]')
  if (card === null) {
    throw new Error(`No card holds the title « ${title} ».`)
  }
  return card
}

export const isOnACard = (element: HTMLElement) => element.closest('[data-slot="card"]') !== null
