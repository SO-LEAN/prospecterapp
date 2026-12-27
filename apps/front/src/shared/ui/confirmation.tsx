import { type ReactNode, useRef } from 'react'
import { Button } from './button'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from './dialog'

type Props = {
  open: boolean
  onOpenChange: (open: boolean) => void
  /** Names the gesture and what it acts on. */
  title: string
  description: string
  keep: string
  /** Names the gesture. */
  confirm: string
  onConfirm: () => void
  /** The details show, for example, who cancelled an exchange. */
  children?: ReactNode
}

/** The focus opens on the button that confirms, so Enter confirms and Escape gives up. */
export function Confirmation({
  open,
  onOpenChange,
  title,
  description,
  keep,
  confirm,
  onConfirm,
  children,
}: Props) {
  const confirmButton = useRef<HTMLButtonElement>(null)
  const confirmed = () => {
    onOpenChange(false)
    onConfirm()
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent
        onOpenAutoFocus={(event) => {
          event.preventDefault()
          confirmButton.current?.focus()
        }}
      >
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        {children}
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="ghost">{keep}</Button>
          </DialogClose>
          <Button ref={confirmButton} variant="destructive" onClick={confirmed}>
            {confirm}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
