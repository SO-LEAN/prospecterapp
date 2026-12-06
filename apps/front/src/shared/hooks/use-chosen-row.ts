import { useNavigate, useSearch } from '@tanstack/react-router'
import type { ChosenRow } from './use-reading-pane'

/**
 * Choosing a row replaces the list's address rather than adding one, so that going back leaves the list at once. The
 * list stays where the member scrolled it.
 */
const IN_PLACE = { replace: true, resetScroll: false } as const

/** The row a list's address names (`?selected=<id>`), and how to choose another one. */
export function useChosenRow() {
  const { selected } = useSearch({ strict: false })
  const navigate = useNavigate()

  return {
    chosen: selected === undefined ? undefined : { id: selected },
    choose: ({ id }: ChosenRow) =>
      void navigate({ to: '.', search: (search) => ({ ...search, selected: id }), ...IN_PLACE }),
  }
}
