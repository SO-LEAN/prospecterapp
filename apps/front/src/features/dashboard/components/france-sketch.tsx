import { cn } from '@/shared/lib/utils'

export type Dot = { key: string; latitude: number; longitude: number; className: string }

type Props = { dots: Dot[]; className?: string }

/** The sketch's bounds, in degrees: metropolitan France, Corsica included. */
const WEST = -5.2
const EAST = 9.6
const SOUTH = 41.3
const NORTH = 51.1

/** France's middle latitude, where a degree of longitude is about 0.69 of a degree of latitude. */
const MIDDLE_LATITUDE = 46.2
const UNITS_PER_DEGREE = 10
const DOT_RADIUS = 1.6

/**
 * Metropolitan France's outline, simplified to a few dozen points « longitude,latitude », clockwise from Dunkirk. It is
 * one string, and the sketch projects it only when it draws: a value that the module computes while it loads would
 * make every test run against each of its mutants (docs/architecture/tests.md, "A static mutant").
 */
const OUTLINE =
  '2.55,51.09 3.2,50.75 4.15,50.3 4.85,50.15 5.8,49.55 6.4,49.45 7.6,48.95 8.2,48.97 7.6,47.6 7.0,47.45 6.1,46.4 ' +
  '6.8,46.1 7.05,45.9 6.6,45.1 7.0,44.2 7.5,43.78 6.2,43.1 5.0,43.4 4.0,43.5 3.1,43.0 3.15,42.45 1.7,42.5 0.0,42.7 ' +
  '-1.75,43.35 -1.3,44.4 -1.2,46.1 -2.2,46.9 -2.5,47.3 -4.4,47.8 -4.75,48.4 -3.5,48.85 -1.9,48.65 -1.6,49.65 ' +
  '-1.25,49.7 -0.2,49.3 0.2,49.7 1.5,50.15 1.6,50.9'

/**
 * A sketch of metropolitan France with a dot at each place given, which its caller keeps in metropolitan France. It
 * only illustrates what a list beside it says, so screen readers skip it.
 */
export function FranceSketch({ dots, className }: Props) {
  return (
    <svg aria-hidden viewBox={`0 0 ${xOf(EAST)} ${yOf(SOUTH)}`} className={className}>
      <polygon points={projectedOutline()} className="fill-muted stroke-border" strokeWidth={0.5} />
      {dots.map((dot) => (
        <circle
          key={dot.key}
          cx={xOf(dot.longitude)}
          cy={yOf(dot.latitude)}
          r={DOT_RADIUS}
          className={cn('stroke-card', dot.className)}
          strokeWidth={0.4}
        />
      ))}
    </svg>
  )
}

/** A degree of longitude is shorter than a degree of latitude, by the cosine of the latitude. */
const xOf = (longitude: number) =>
  (longitude - WEST) * Math.cos((MIDDLE_LATITUDE * Math.PI) / 180) * UNITS_PER_DEGREE

const yOf = (latitude: number) => (NORTH - latitude) * UNITS_PER_DEGREE

function projectedOutline(): string {
  return OUTLINE.split(' ')
    .map((point) => point.split(',').map(Number))
    .map(([longitude = 0, latitude = 0]) => `${xOf(longitude)},${yOf(latitude)}`)
    .join(' ')
}
