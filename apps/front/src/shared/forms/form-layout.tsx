import type { ReactNode } from 'react'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'

export type FormLayout = {
  spacing: string
  Group: (props: { title: string; children: ReactNode }) => ReactNode
  Actions: (props: { children: ReactNode }) => ReactNode
}

export const inACard: FormLayout = {
  spacing: 'space-y-4',
  Group: LegendGroup,
  Actions: ButtonRow,
}

export const onCards: FormLayout = {
  spacing: 'space-y-6',
  Group: CardGroup,
  Actions: StickyBar,
}

function CardGroup({ title, children }: { title: string; children: ReactNode }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{title}</CardTitle>
      </CardHeader>
      <CardContent className="grid grid-cols-1 gap-5 sm:grid-cols-2">{children}</CardContent>
    </Card>
  )
}

function StickyBar({ children }: { children: ReactNode }) {
  return (
    <div className="sticky bottom-[var(--tab-bar,0px)] -mx-4 flex justify-end gap-2 border-t bg-background/80 px-4 py-4 backdrop-blur md:mx-0 md:rounded-xl md:border">
      {children}
    </div>
  )
}

function LegendGroup({ title, children }: { title: string; children: ReactNode }) {
  return (
    <fieldset className="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <legend className="mb-2 font-medium text-sm">{title}</legend>
      {children}
    </fieldset>
  )
}

function ButtonRow({ children }: { children: ReactNode }) {
  return <div className="flex justify-end gap-2">{children}</div>
}
