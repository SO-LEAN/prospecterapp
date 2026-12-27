import linkedInLogo from '@/assets/platforms/linkedin.svg'
import { cn } from '@/shared/lib/utils'

/** LinkedIn's platform mark file, so that LinkedIn's logo exists once. The file is a plain square: LinkedIn rounds its corners. */
export function LinkedInLogo({ className }: { className?: string }) {
  return <img src={linkedInLogo} alt="" className={cn('rounded-[7%]', className)} aria-hidden />
}
