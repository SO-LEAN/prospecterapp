import { useLocation, useNavigate, useSearch } from '@tanstack/react-router'
import { useCallback, useMemo } from 'react'
import { z } from 'zod'
import type { ChosenRow } from './use-reading-pane'

/**
 * Choosing a row replaces the list's address rather than adding one, so that going back leaves the list at once. The
 * list stays where the member scrolled it.
 */
const IN_PLACE = { replace: true, resetScroll: false } as const

/** Where the tab's history keeps the rows around the chosen one, which the address does not name. */
const AROUND = 'aroundTheChosenRow'

/** The rows around the chosen one, as the tab's history kept them. Anything else counts as none. */
const around = z
  .object({ following: z.string().optional(), preceding: z.string().optional() })
  .optional()
  .catch(undefined)

const aroundIn = (state: object) => around.parse(AROUND in state ? state[AROUND] : undefined)

/**
 * The row a list's address names (`?selected=<id>`), and how to choose another one. The tab's history keeps the rows
 * that followed and preceded it, so that the list can return to one of them once the chosen row left it. The row and
 * the way to choose keep their identity from one render to the next, even where the React Compiler does not memoize
 * the hook, as in the mutation's instrumented code: the rows' button refs follow them, and new ones on each render
 * would render the list again without end.
 */
export function useChosenRow() {
  const { selected } = useSearch({ strict: false })
  const rowsAround = useLocation({ select: ({ state }) => aroundIn(state) })
  const navigate = useNavigate()
  const following = rowsAround?.following
  const preceding = rowsAround?.preceding

  return {
    chosen: useMemo(
      () => (selected === undefined ? undefined : { id: selected, following, preceding }),
      [selected, following, preceding],
    ),
    choose: useCallback(
      ({ id, following, preceding }: ChosenRow) =>
        void navigate({
          to: '.',
          search: (search) => ({ ...search, selected: id }),
          state: (state) => ({ ...state, [AROUND]: { following, preceding } }),
          ...IN_PLACE,
        }),
      [navigate],
    ),
  }
}
