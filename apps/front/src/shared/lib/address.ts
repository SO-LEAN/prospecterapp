import type { components } from '@/shared/api/schema'
import { countryName } from './countries'

type Address = components['schemas']['AddressResource']
type Location = components['schemas']['LocationResource']

export function addressLines(address: Address | null | undefined): string[] {
  if (!address) {
    return []
  }
  return [
    address.street,
    [address.postalCode, address.city].filter(Boolean).join(' '),
    countryName(address.country),
  ].filter((line): line is string => Boolean(line))
}

export const placeOf = (address: Address | null | undefined): string => addressLines(address).join(', ')

/** OpenStreetMap searches a free-form address as it is. */
export type Destination = Location | string

const coordinates = ({ latitude, longitude }: Location) => `${latitude},${longitude}`

const positionOf = (destination: Destination) =>
  typeof destination === 'string' ? destination : coordinates(destination)

export function directionsUrl(to: Destination, from?: Location | null): string {
  const route = new URLSearchParams({ ...(from ? { from: coordinates(from) } : {}), to: positionOf(to) })

  return `https://www.openstreetmap.org/directions?${route}`
}
