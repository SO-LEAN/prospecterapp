import type { Exchange } from './queries'

type Status = Pick<Exchange, 'status'>

/**
 * A past exchange is still to handle while it stays planned: nobody marked it done, missed or cancelled. It is not the
 * last exchange yet, so the timelines show it apart from the past ones.
 */
export const stillToHandle = (exchange: Status): boolean => exchange.status === 'planned'

/** The past exchanges still to handle, apart from those handled, each part in the timeline's order. */
export function toHandleApart<Item>(past: Item[], exchangeOf: (item: Item) => Status) {
  return {
    toHandle: past.filter((item) => stillToHandle(exchangeOf(item))),
    handled: past.filter((item) => !stillToHandle(exchangeOf(item))),
  }
}
