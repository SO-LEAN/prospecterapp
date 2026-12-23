import { countryName } from '@/shared/lib/countries'
import type { OrganizationSummary } from './queries'

export function localityOf(organization: OrganizationSummary) {
  const place = [organization.postalCode, organization.city].filter(Boolean).join(' ')
  return [place, countryName(organization.country)].filter(Boolean).join(', ')
}
