import { useLocation, useNavigate, useSearch } from '@tanstack/react-router'
import { useCallback, useMemo } from 'react'
import { z } from 'zod'
import type { ChosenRow } from './use-reading-pane'

/** Choosing a row replaces the list's address, so that going back leaves the list at once. */
const IN_PLACE = { replace: true, resetScroll: false } as const

/** The address does not name the rows around the chosen one. */
const AROUND = 'aroundTheChosenRow'

/** Any other value counts as none. */
const around = z
  .object({ following: z.string().optional(), preceding: z.string().optional() })
  .optional()
  .catch(undefined)

const aroundIn = (state: object) => around.parse(AROUND in state ? state[AROUND] : undefined)

/**
 * The row and the way to choose keep their identity from one render to the next, even where the React Compiler does
 * not memoize the hook, as in the mutation's instrumented code: new ones on each render would render the list again
 * without end.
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
