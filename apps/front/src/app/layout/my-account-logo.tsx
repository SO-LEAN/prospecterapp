import type { Account } from '@/features/account/mutations'
import { AccountLogo } from '@/shared/ui/account-logo'
import { BrandMark } from './brand'

export function MyAccountLogo({ account, className }: { account: Account; className?: string }) {
  const { logo } = account.organization
  if (!logo) return <BrandMark className={className} />

  return <AccountLogo logoUrl={logo.mediumUrl} className={className} />
}
