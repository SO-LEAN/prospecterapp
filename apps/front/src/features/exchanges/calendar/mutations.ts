import { type QueryClient, useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { readTheTimelinesAgain } from '../mutations'
import { exchangeQuery } from '../queries'
import { withTheGesture } from './gestures'
import type { CalendarExchange } from './queries'

/**
 * Where a calendar exchange goes, for how long, and whether the toast moves it back where it was. A move follows the
 * exchange's `move` link. Moving it back follows `moveBack`, the link that the move answered.
 */
export type CalendarMove = {
  item: CalendarExchange
  occurredAt: Date
  durationInMinutes: number | null
  undoing?: boolean
  moveBack?: Link
}

type Calendar = { items: CalendarExchange[] }

/** The single toast that offers to move back the last moved exchange. The next move takes its place. */
const LAST_MOVE_TOAST = 'last-move-in-the-calendar'

/** An opened exchange may be moved from its dialog. Moving it back to the earlier moment would silently undo that move. */
export function withdrawTheOfferToMoveBack() {
  toast.dismiss(LAST_MOVE_TOAST)
}

/**
 * Moves an exchange dragged or stretched in the calendar. It shows at once where it was dropped. When the API refuses,
 * it goes back where it was, and the toast of every mutation shows the refusal (`query-client.ts`). Either way, the
 * calendar is read again. Once the exchange is moved, its toast offers to move it back when the API gives the link
 * (`_links.moveBack`, when its former moment is still to come). The offer stays however long the member takes. It
 * ends when another exchange is moved or opened, or when the member leaves the calendar. A move answered after the
 * member left shows its toast without the offer. What follows is in the mutation's options, because the toast
 * outlives any component.
 */
export function useMoveInTheCalendar() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()
  const calendarLeft = useRef(false)

  const move = useMutation({
    mutationFn: ({ item, occurredAt, durationInMinutes, moveBack }: CalendarMove) =>
      perform('move', {
        link: moveBack ?? item.exchange._links.move,
        body: { occurredAt: occurredAt.toISOString(), durationInMinutes },
      }),
    onMutate: async (moved: CalendarMove) => {
      await queryClient.cancelQueries({ queryKey: queryKeys.myCalendar })
      const before = queryClient.getQueriesData<Calendar>({ queryKey: queryKeys.myCalendar })
      showMoved(queryClient, moved)
      return { before }
    },
    onError: (_error, _moved, onMutateResult) => {
      for (const [queryKey, calendar] of onMutateResult?.before ?? [])
        queryClient.setQueryData(queryKey, calendar)
    },
    onSettled: () =>
      Promise.all([
        queryClient.invalidateQueries({ queryKey: queryKeys.myCalendar }),
        queryClient.invalidateQueries({ queryKey: queryKeys.myDay }),
      ]),
    onSuccess: (exchange, { item, undoing }) => {
      queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
      readTheTimelinesAgain(queryClient)
      if (undoing) {
        toast.success(t('calendar.moveUndone'))
        return
      }
      const { moveBack } = exchange._links
      if (calendarLeft.current || !moveBack) {
        withdrawTheOfferToMoveBack()
        toast.success(t('exchanges.handling.moved'))
        return
      }
      toast.success(t('exchanges.handling.moved'), {
        id: LAST_MOVE_TOAST,
        duration: Number.POSITIVE_INFINITY,
        action: { label: t('common.undo'), onClick: () => move.mutate(backWhereItWas(item, moveBack)) },
      })
    },
  })

  useEffect(() => {
    calendarLeft.current = false
    return () => {
      calendarLeft.current = true
      withdrawTheOfferToMoveBack()
    }
  }, [])

  return move
}

function backWhereItWas(item: CalendarExchange, moveBack: Link): CalendarMove {
  return {
    item,
    moveBack,
    occurredAt: new Date(item.exchange.occurredAt),
    durationInMinutes: item.exchange.durationInMinutes ?? null,
    undoing: true,
  }
}

function showMoved(queryClient: QueryClient, { item, occurredAt, durationInMinutes }: CalendarMove) {
  queryClient.setQueriesData<Calendar>(
    { queryKey: queryKeys.myCalendar },
    (calendar) =>
      calendar && {
        ...calendar,
        items: withTheGesture(calendar.items, { id: item.exchange.id, occurredAt, durationInMinutes }),
      },
  )
}
