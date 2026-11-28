import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import {
  MyOrganizationAddressSection,
  MyOrganizationIdentitySection,
  MyOrganizationLogoSection,
} from '@/features/account/components/account-sections'
import { accountQuery } from '@/features/account/queries'

/** The app's layout has already read my account. */
export const Route = createFileRoute('/_app/settings/organization')({
  component: MyOrganization,
})

function MyOrganization() {
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="space-y-6">
      <MyOrganizationIdentitySection account={account} />
      <MyOrganizationAddressSection account={account} />
      <MyOrganizationLogoSection account={account} />
    </div>
  )
}
