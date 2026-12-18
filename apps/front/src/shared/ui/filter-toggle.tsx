import { Check } from 'lucide-react'
import type { ReactNode } from 'react'
import { Button } from '@/shared/ui/button'

/** A pressed filter's look in both themes: the primary stroke on the accent, never the colour alone. */
const PRESSED =
  'aria-pressed:border-primary aria-pressed:bg-accent aria-pressed:text-accent-foreground dark:aria-pressed:border-primary dark:aria-pressed:bg-accent'

/** A filter the member turns on or off, which shows at a glance that it is on. */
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
