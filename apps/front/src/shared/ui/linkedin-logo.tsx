import linkedInLogo from '@/assets/platforms/linkedin.svg'
import { cn } from '@/shared/lib/utils'

/**
 * LinkedIn's « in », in its colour: the mark of the service that hosts a profile, not one of our tokens. It is the file
 * of LinkedIn's platform mark, so that LinkedIn's logo exists once. The file is a plain square: LinkedIn rounds its
 * corners.
 */
export function LinkedInLogo({ className }: { className?: string }) {
  return <img src={linkedInLogo} alt="" className={cn('rounded-[7%]', className)} aria-hidden />
}
