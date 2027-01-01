import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import {
  ContactDetailsSection,
  NameSection,
  PictureSection,
} from '@/features/account/components/account-sections'
import { LanguageSection } from '@/features/account/components/language-section'
import { accountQuery } from '@/features/account/queries'

/** The app's layout has already read my account. */
export const Route = createFileRoute('/_app/settings/profile')({
  component: MyProfile,
})

function MyProfile() {
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="space-y-6">
      <PictureSection account={account} />
      <NameSection account={account} />
      <ContactDetailsSection account={account} />
      <LanguageSection account={account} />
    </div>
  )
}
