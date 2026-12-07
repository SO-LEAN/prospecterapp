import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { BrandMark } from './brand'

type Props = { title: string; description: string; brand?: ReactNode; foot?: ReactNode; children?: ReactNode }

/**
 * A page with one card under the brand, outside the application shell: signing in, completing a profile, a booking page.
 * A page given its own brand and foot, such as the logo of the account that invites, shows them in place of Prospecter's
 * brand and copyright.
 */
export function CardPage({
  title,
  description,
  brand = <ProspecterBrand />,
  foot = <Copyright />,
  children,
}: Props) {
  return (
    <main className="grid min-h-dvh place-items-center bg-background p-6">
      <div className="grid w-full max-w-sm gap-6">
        <div className="flex flex-col items-center gap-2">{brand}</div>
        <Card>
          <CardHeader>
            <CardTitle>
              <h1 className="text-xl">{title}</h1>
            </CardTitle>
            <CardDescription>{description}</CardDescription>
          </CardHeader>
          {children && <CardContent>{children}</CardContent>}
        </Card>
        {foot}
      </div>
    </main>
  )
}

function ProspecterBrand() {
  const { t } = useTranslation()

  return (
    <>
      <BrandMark className="size-20" />
      <span className="font-semibold text-2xl tracking-tight">{t('app.name')}</span>
    </>
  )
}

function Copyright() {
  const { t } = useTranslation()

  return (
    <footer className="text-center text-muted-foreground text-xs">
      {t('app.copyright', { year: new Date().getFullYear() })}
    </footer>
  )
}
