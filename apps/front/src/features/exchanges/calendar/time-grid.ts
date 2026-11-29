import type { Exchange } from '../queries'

/** A logged exchange has no duration. It takes up half an hour, so that it can be read. */
const SHORTEST_SHOWN_IN_MINUTES = 30
const MINUTES_IN_AN_HOUR = 60
const MINUTES_IN_A_DAY = 24 * MINUTES_IN_AN_HOUR

/**
 * Where an exchange is in its day, in hours from midnight, the lane it takes among the exchanges it overlaps, and the
 * number of its moment: the exchanges that overlap one another, counted from the day's first.
 */
export type Placed<Item> = {
  item: Item
  start: number
  length: number
  lane: number
  lanes: number
  moment: number
}

type Timed = { exchange: Pick<Exchange, 'occurredAt' | 'durationInMinutes'> }

/**
 * Places a day's exchanges side by side when they overlap, in the browser's time zone. Each one takes the first lane
 * free at its start. The lanes of a group of overlapping exchanges share the width.
 */
export function placeInTheDay<Item extends Timed>(items: Item[]): Placed<Item>[] {
  const timed = items
    .map((item) => ({ item, ...minutesOf(item) }))
    .sort((one, other) => one.from - other.from || other.until - one.until)
  const placed: Placed<Item>[] = []
  let group = aNewGroup<Item>()
  let moment = 0

  for (const { item, from, until } of timed) {
    if (from >= group.until) {
      group = aNewGroup<Item>()
      moment += 1
    }
    const free = group.lanes.findIndex((laneUntil) => laneUntil <= from)
    const lane = free === -1 ? group.lanes.length : free
    group.lanes[lane] = until
    group.until = Math.max(group.until, until)
    const one = {
      item,
      start: from / MINUTES_IN_AN_HOUR,
      length: (until - from) / MINUTES_IN_AN_HOUR,
      lane,
      lanes: 0,
      moment,
    }
    group.members.push(one)
    for (const member of group.members) member.lanes = group.lanes.length
    placed.push(one)
  }
  return placed
}

/** The exchanges that overlap one another, the moment each lane is free again, and the moment all of them are. */
type Group<Item> = { lanes: number[]; members: Placed<Item>[]; until: number }

function aNewGroup<Item>(): Group<Item> {
  return { lanes: [], members: [], until: Number.NEGATIVE_INFINITY }
}

/** The moment in hours from midnight: where the line of now is. */
export function hoursFromMidnight(moment: Date): number {
  return moment.getHours() + moment.getMinutes() / MINUTES_IN_AN_HOUR
}

function minutesOf({ exchange }: Timed): { from: number; until: number } {
  const start = new Date(exchange.occurredAt)
  const from = start.getHours() * MINUTES_IN_AN_HOUR + start.getMinutes()
  const shown = Math.max(exchange.durationInMinutes ?? 0, SHORTEST_SHOWN_IN_MINUTES)

  return { from, until: Math.min(from + shown, MINUTES_IN_A_DAY) }
}

/** How many more a crowded moment holds than its column shows, where its « +n » goes, and all its exchanges. */
export type Crowded<Item> = { start: number; lane: number; lanes: number; more: number; moment: Item[] }

/**
 * Keeps the lanes that fit in a column. A moment that needs more shows the lanes that fit, sharing the width between
 * them, then, in its last lane under the moment, a « +n » that lists all the moment's exchanges.
 */
export function fitInTheColumn<Item>(
  placed: Placed<Item>[],
  lanesThatFit: number,
): { shown: Placed<Item>[]; crowded: Crowded<Item>[] } {
  const moments = [...Map.groupBy(placed, ({ moment }) => moment).values()]

  return {
    shown: moments.flatMap((members) => shownOf(members, lanesThatFit)),
    crowded: moments.flatMap((members) => crowdedOf(members, lanesThatFit)),
  }
}

function shownOf<Item>(members: Placed<Item>[], lanesThatFit: number): Placed<Item>[] {
  return members
    .filter(({ lane }) => lane < lanesThatFit)
    .map((one) => ({ ...one, lanes: Math.min(one.lanes, lanesThatFit) }))
}

function crowdedOf<Item>(members: Placed<Item>[], lanesThatFit: number): Crowded<Item>[] {
  const hidden = members.filter(({ lane }) => lane >= lanesThatFit)
  if (hidden.length === 0) return []

  return [
    {
      start: Math.max(...members.map(({ start, length }) => start + length)),
      lane: lanesThatFit - 1,
      lanes: lanesThatFit,
      more: hidden.length,
      moment: members.map(({ item }) => item),
    },
  ]
}

/** How many lanes of a readable width a column of this width holds, at least one. Before its layout, it holds them all. */
export function lanesThatFit(columnWidth: number, laneWidth: number): number {
  if (columnWidth === 0) return Number.POSITIVE_INFINITY
  return Math.max(1, Math.floor(columnWidth / laneWidth))
}
