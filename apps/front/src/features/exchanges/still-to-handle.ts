import type { Exchange } from './queries'

type Status = Pick<Exchange, 'status'>

/** A past exchange still planned is not the last exchange yet, so the timelines show it apart from the past ones. */
const stillToHandle = (exchange: Status): boolean => exchange.status === 'planned'

export function toHandleApart<Item>(past: Item[], exchangeOf: (item: Item) => Status) {
  return {
    toHandle: past.filter((item) => stillToHandle(exchangeOf(item))),
    handled: past.filter((item) => !stillToHandle(exchangeOf(item))),
  }
}
