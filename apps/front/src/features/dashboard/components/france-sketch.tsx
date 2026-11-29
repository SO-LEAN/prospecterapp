import { cn } from '@/shared/lib/utils'

export type Dot = { key: string; latitude: number; longitude: number; className: string }

type Props = { dots: Dot[]; className?: string }

/** Metropolitan France's bounds, in degrees, Corsica included. */
const WEST = -5.2
const EAST = 9.6
const SOUTH = 41.3
const NORTH = 51.1

/** A degree of longitude is shorter than a degree of latitude: at France's middle, about 0.69 of it. */
const LONGITUDE_SHRINK = Math.cos((46.2 * Math.PI) / 180)
const UNITS_PER_DEGREE = 10
const WIDTH = (EAST - WEST) * LONGITUDE_SHRINK * UNITS_PER_DEGREE
const HEIGHT = (NORTH - SOUTH) * UNITS_PER_DEGREE
const DOT_RADIUS = 1.6

/** Metropolitan France's outline, simplified to a few dozen points (longitude, latitude), clockwise from Dunkirk. */
const OUTLINE: [number, number][] = [
  [2.55, 51.09],
  [3.2, 50.75],
  [4.15, 50.3],
  [4.85, 50.15],
  [5.8, 49.55],
  [6.4, 49.45],
  [7.6, 48.95],
  [8.2, 48.97],
  [7.6, 47.6],
  [7.0, 47.45],
  [6.1, 46.4],
  [6.8, 46.1],
  [7.05, 45.9],
  [6.6, 45.1],
  [7.0, 44.2],
  [7.5, 43.78],
  [6.2, 43.1],
  [5.0, 43.4],
  [4.0, 43.5],
  [3.1, 43.0],
  [3.15, 42.45],
  [1.7, 42.5],
  [0.0, 42.7],
  [-1.75, 43.35],
  [-1.3, 44.4],
  [-1.2, 46.1],
  [-2.2, 46.9],
  [-2.5, 47.3],
  [-4.4, 47.8],
  [-4.75, 48.4],
  [-3.5, 48.85],
  [-1.9, 48.65],
  [-1.6, 49.65],
  [-1.25, 49.7],
  [-0.2, 49.3],
  [0.2, 49.7],
  [1.5, 50.15],
  [1.6, 50.9],
]

const xOf = (longitude: number) => (longitude - WEST) * LONGITUDE_SHRINK * UNITS_PER_DEGREE
const yOf = (latitude: number) => (NORTH - latitude) * UNITS_PER_DEGREE

const OUTLINE_POINTS = OUTLINE.map(([longitude, latitude]) => `${xOf(longitude)},${yOf(latitude)}`).join(' ')

const isInMetropolitanFrance = ({ latitude, longitude }: Dot) =>
  latitude >= SOUTH && latitude <= NORTH && longitude >= WEST && longitude <= EAST

/**
 * A sketch of metropolitan France with a dot at each place given. It only illustrates what a list beside it says, so
 * screen readers skip it. A place overseas or abroad gets no dot.
 */
export function FranceSketch({ dots, className }: Props) {
  return (
    <svg aria-hidden viewBox={`0 0 ${WIDTH} ${HEIGHT}`} className={className}>
      <polygon points={OUTLINE_POINTS} className="fill-muted stroke-border" strokeWidth={0.5} />
      {dots.filter(isInMetropolitanFrance).map((dot) => (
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
