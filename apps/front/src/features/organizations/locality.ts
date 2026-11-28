import { countryName } from '@/shared/lib/countries'
import type { OrganizationSummary } from './queries'

/** Its postal code and city, then its country: « 75015 Paris, France ». */
export function localityOf(organization: OrganizationSummary) {
  const place = [organization.postalCode, organization.city].filter(Boolean).join(' ')
  return [place, countryName(organization.country)].filter(Boolean).join(', ')
}
