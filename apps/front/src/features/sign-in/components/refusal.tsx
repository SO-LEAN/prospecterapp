import { CircleAlert } from 'lucide-react'
import { Alert, AlertDescription } from '@/shared/ui/alert'

/** Shows why the user pool refused, under the form, in the danger color. */
export function Refusal({ children }: { children: string }) {
  return (
    <Alert variant="destructive">
      <CircleAlert aria-hidden />
      <AlertDescription>{children}</AlertDescription>
    </Alert>
  )
}
