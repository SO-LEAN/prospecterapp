import { cn } from '@/shared/lib/utils'
import type { ToDo } from '../queries'
import { useToggle } from '../use-toggle'

type Props = {
  toDo: ToDo
  undoable?: boolean
  className?: string
}

export function ToDoBox({ toDo, undoable, className }: Props) {
  const toggle = useToggle(toDo, { undoable })

  return <input type="checkbox" className={cn('size-3.5 shrink-0 accent-primary', className)} {...toggle} />
}
