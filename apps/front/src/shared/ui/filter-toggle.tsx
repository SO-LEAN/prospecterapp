import { Check } from 'lucide-react'
import type { ReactNode } from 'react'
import { Button } from '@/shared/ui/button'

const PRESSED =
  'aria-pressed:border-primary aria-pressed:bg-accent aria-pressed:text-accent-foreground dark:aria-pressed:border-primary dark:aria-pressed:bg-accent'

export function FilterToggle({
  pressed,
  onPressedChange,
  size,
  children,
}: {
  pressed: boolean
  onPressedChange: (pressed: boolean) => void
  size?: 'default' | 'sm'
  children: ReactNode
}) {
  return (
    <Button
      variant="outline"
      size={size}
      className={PRESSED}
      aria-pressed={pressed}
      onClick={() => onPressedChange(!pressed)}
    >
      {pressed && <Check aria-hidden />}
      {children}
    </Button>
  )
}
