import { describe, expect, it } from 'vitest'
import { fitInTheColumn, hoursFromMidnight, lanesThatFit, placeInTheDay } from './time-grid'

const at = (hour: number, minute: number, durationInMinutes: number | null = 30) => ({
  exchange: { occurredAt: new Date(2026, 10, 17, hour, minute).toISOString(), durationInMinutes },
})
const placed = (items: ReturnType<typeof at>[]) =>
  placeInTheDay(items).map(({ start, length, lane, lanes }) => [start, length, lane, lanes])

describe('placeInTheDay', () => {
  it('places an exchange at its hour for its duration', () => {
    expect(placed([at(14, 30, 90)])).toEqual([[14.5, 1.5, 0, 1]])
  })

  it('gives a noted exchange the room of half an hour', () => {
    expect(placed([at(9, 0, null)])).toEqual([[9, 0.5, 0, 1]])
  })

  it('puts the exchanges overlapping side by side, the others full width', () => {
    expect(placed([at(14, 0, 60), at(14, 30), at(15, 0), at(17, 0)])).toEqual([
      [14, 1, 0, 2],
      [14.5, 0.5, 1, 2],
      [15, 0.5, 0, 1],
      [17, 0.5, 0, 1],
    ])
  })

  it('takes again a lane freed in the group', () => {
    expect(placed([at(14, 0, 120), at(14, 0), at(14, 30)])).toEqual([
      [14, 2, 0, 2],
      [14, 0.5, 1, 2],
      [14.5, 0.5, 1, 2],
    ])
  })

  it('places them by their start whatever their order, the longest first when they start together', () => {
    expect(placed([at(15, 0), at(9, 0, 30), at(9, 0, 120)])).toEqual([
      [9, 2, 0, 2],
      [9, 0.5, 1, 2],
      [15, 0.5, 0, 1],
    ])
  })

  it('never runs past midnight', () => {
    expect(placed([at(23, 45, 60)])).toEqual([[23.75, 0.25, 0, 1]])
  })
})

describe('hoursFromMidnight', () => {
  it('says where the line of now stands', () => {
    expect(hoursFromMidnight(new Date(2026, 10, 17, 10, 15))).toBe(10.25)
  })
})

describe('fitInTheColumn', () => {
  const fitted = (items: ReturnType<typeof at>[], lanes: number) =>
    fitInTheColumn(placeInTheDay(items), lanes)

  it('keeps a moment whose lanes fit as placed, with no « +n »', () => {
    const [first, second] = [at(14, 0), at(14, 15)]

    expect(fitted([first, second], 3)).toEqual({
      shown: [
        { item: first, start: 14, length: 0.5, lane: 0, lanes: 2, moment: 1, besideMore: false },
        { item: second, start: 14.25, length: 0.5, lane: 1, lanes: 2, moment: 1, besideMore: false },
      ],
      crowded: [],
    })
  })

  it('shows only the lanes that fit of a moment that needs more, sharing the width between them', () => {
    const [first, second, third] = [at(21, 44), at(21, 45), at(21, 46)]

    expect(
      fitted([first, second, third], 2).shown.map(({ item, lane, lanes }) => [item, lane, lanes]),
    ).toEqual([
      [first, 0, 2],
      [second, 1, 2],
    ])
  })

  it('says how many more a crowded moment holds, in its last lane, from the first one it hides', () => {
    const moment = [at(21, 0, 60), at(21, 15, 60), at(21, 30, 60), at(21, 45, 60)]

    expect(fitted([...moment, at(9, 0)], 2).crowded).toEqual([
      { start: 21.5, lane: 1, lanes: 2, more: 2, moment },
    ])
  })

  it('leaves room for the « +n » to the exchanges in its lane only', () => {
    const [first, second, third] = [at(21, 0, 60), at(21, 15, 60), at(21, 30, 60)]
    const [morning, overlapping] = [at(9, 0), at(9, 15)]

    expect(
      fitted([first, second, third, morning, overlapping], 2).shown.map(({ item, besideMore }) => [
        item,
        besideMore,
      ]),
    ).toEqual([
      [morning, false],
      [overlapping, false],
      [first, false],
      [second, true],
    ])
  })
})

describe('lanesThatFit', () => {
  it('fits as many lanes as their readable width allows', () => {
    expect(lanesThatFit(270, 88)).toBe(3)
  })

  it('keeps one lane in a column narrower than a lane', () => {
    expect(lanesThatFit(50, 88)).toBe(1)
  })

  it('holds every lane in a column not laid out yet', () => {
    expect(lanesThatFit(0, 88)).toBe(Number.POSITIVE_INFINITY)
  })
})
