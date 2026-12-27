import { CircleAlert } from 'lucide-react'
import { Alert, AlertDescription } from '@/shared/ui/alert'

export function Refusal({ children }: { children: string }) {
  return (
    <Alert variant="destructive">
      <CircleAlert aria-hidden />
      <AlertDescription>{children}</AlertDescription>
    </Alert>
  )
}
