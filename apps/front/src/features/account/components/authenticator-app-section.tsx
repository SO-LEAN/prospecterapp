import { zodResolver } from '@hookform/resolvers/zod'
import { useSuspenseQuery } from '@tanstack/react-query'
import QRCode from 'qrcode'
import { useEffect, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { authenticatorCode } from '@/shared/auth/authenticator-code'
import { useImpersonation } from '@/shared/auth/impersonation'
import type { AuthenticatorAppSetup } from '@/shared/auth/session'
import { isTooManyAttempts, isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { i18n } from '@/shared/i18n'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/shared/ui/dialog'
import { Input } from '@/shared/ui/input'
import {
  useAssociateAuthenticatorApp,
  useTurnAuthenticatorAppOff,
  useTurnAuthenticatorAppOn,
  useTurnTheMembersAuthenticatorAppOff,
} from '../mutations'
import { authenticatorAppQuery, signInQuery } from '../queries'

/** The user pool's refusal of a code: `EnableSoftwareTokenMFAException` on MiniStack, `CodeMismatchException` on AWS. */
const WRONG_CODE = ['EnableSoftwareTokenMFAException', 'CodeMismatchException']

const isWrongCode = (error: unknown) => isUserPoolRefusal(error) && WRONG_CODE.includes(error.code)

const turningOnRefusal = (error: unknown) =>
  isTooManyAttempts(error)
    ? i18n.t('signIn.tooManyAttempts')
    : i18n.t('account.authenticatorApp.turningOnFailed')

const firstCodeSchema = z.object({ code: authenticatorCode() })

type FirstCode = z.infer<typeof firstCodeSchema>

/**
 * My authenticator app: whether my sign-in asks for its code after my password, turning it on and off. In a member's
 * place, the super administrator reads the member's app from the API instead, and may only turn it off.
 */
export function AuthenticatorAppSection() {
  const impersonating = useImpersonation((state) => state.member !== null)

  return impersonating ? <TheMembersAuthenticatorApp /> : <MyAuthenticatorApp />
}

/**
 * The authenticator app of the member whose place I take. Turning it on needs the member's phone, so the section
 * offers « Désactiver » alone.
 */
function TheMembersAuthenticatorApp() {
  const { t } = useTranslation()
  const titleId = useId()
  const { data: signIn } = useSuspenseQuery(signInQuery())
  const turnOff = useTurnTheMembersAuthenticatorAppOff(signIn._links.turnMyAuthenticatorAppOff)

  return (
    <Card role="region" aria-labelledby={titleId}>
      <CardHeader>
        <CardTitle id={titleId}>{t('account.sections.authenticatorApp')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <p>
          {signIn.authenticatorAppIsOn ? t('account.authenticatorApp.on') : t('account.authenticatorApp.off')}
        </p>
        {signIn._links.turnMyAuthenticatorAppOff && <TurnOffButton turnOff={turnOff} />}
      </CardContent>
    </Card>
  )
}

function MyAuthenticatorApp() {
  const { t } = useTranslation()
  const titleId = useId()
  const { data: isOn } = useSuspenseQuery(authenticatorAppQuery())
  const { data: signIn } = useSuspenseQuery(signInQuery())
  const associate = useAssociateAuthenticatorApp()
  const turnOff = useTurnAuthenticatorAppOff()
  const setup = associate.data

  return (
    <Card role="region" aria-labelledby={titleId}>
      <CardHeader>
        <CardTitle id={titleId}>{t('account.sections.authenticatorApp')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <p>{isOn ? t('account.authenticatorApp.on') : t('account.authenticatorApp.off')}</p>
        {setup && <TheAppToAdd setup={setup} onClose={associate.reset} />}
        {!setup && isOn && <TurnOffButton turnOff={turnOff} />}
        {!setup && !isOn && (
          <Button disabled={associate.isPending} onClick={() => associate.mutate(signIn.loginEmail)}>
            {t('account.authenticatorApp.turnOn')}
          </Button>
        )}
      </CardContent>
    </Card>
  )
}

/** What turns the app off: the user pool for my own, the API for a member whose place I take. */
type TurningOff = { mutate: () => void; reset: () => void; isPending: boolean; isError: boolean }

/** Turns the authenticator app off once I confirm. Cognito checks no code outside the sign-in, so none is asked. */
function TurnOffButton({ turnOff }: { turnOff: TurningOff }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)

  const confirm = () => turnOff.mutate()
  const openOrClose = (opened: boolean) => {
    turnOff.reset()
    setOpen(opened)
  }

  return (
    <Dialog open={open} onOpenChange={openOrClose}>
      <DialogTrigger asChild>
        <Button variant="outline">{t('account.authenticatorApp.turnOff.action')}</Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('account.authenticatorApp.turnOff.title')}</DialogTitle>
          <DialogDescription>{t('account.authenticatorApp.turnOff.description')}</DialogDescription>
        </DialogHeader>
        {turnOff.isError && (
          <Alert variant="destructive">
            <AlertDescription>{t('account.authenticatorApp.turnOff.failed')}</AlertDescription>
          </Alert>
        )}
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="ghost">{t('common.cancel')}</Button>
          </DialogClose>
          <Button variant="destructive" disabled={turnOff.isPending} onClick={confirm}>
            {t('account.authenticatorApp.turnOff.action')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}

/** The QR code my app scans to add Prospecter, drawn in the browser, and its secret for an app that cannot scan. */
function TheAppToAdd({ setup, onClose }: { setup: AuthenticatorAppSetup; onClose: () => void }) {
  const { t } = useTranslation()
  const image = useQrCodeOf(setup.setupUri)
  const turnOn = useTurnAuthenticatorAppOn()
  const form = useGuardedForm<FirstCode>({
    resolver: zodResolver(firstCodeSchema),
    defaultValues: { code: '' },
  })

  const submit = form.handleSubmit(async ({ code }) => {
    try {
      await turnOn.mutateAsync(code)
      onClose()
    } catch (error) {
      if (!isWrongCode(error)) {
        form.setError('root', { message: turningOnRefusal(error) })
        return
      }
      form.resetField('code')
      form.setError('code', { message: t('signIn.wrongCode') }, { shouldFocus: true })
    }
  })

  return (
    <div className="space-y-3">
      <p className="text-muted-foreground text-sm">{t('account.authenticatorApp.scan')}</p>
      {image && <img src={image} alt={t('account.authenticatorApp.qrCode')} className="size-48" />}
      <p className="text-muted-foreground text-sm">
        {t('account.authenticatorApp.orTypeTheSecret')}{' '}
        <code className="font-mono break-all">{setup.secret}</code>
      </p>
      <form onSubmit={submit} noValidate className="grid max-w-sm gap-4">
        {form.formState.errors.root && (
          <Alert variant="destructive">
            <AlertDescription>{form.formState.errors.root.message}</AlertDescription>
          </Alert>
        )}
        <FormField form={form} name="code" label={t('signIn.code')} hint={t('signIn.codeHint')}>
          <Input inputMode="numeric" autoComplete="one-time-code" {...form.register('code')} />
        </FormField>
        <div className="flex flex-wrap gap-2">
          <Button type="submit" disabled={form.formState.isSubmitting}>
            {t('account.authenticatorApp.confirm')}
          </Button>
          <Button type="button" variant="ghost" onClick={onClose}>
            {t('common.cancel')}
          </Button>
        </div>
      </form>
    </div>
  )
}

function useQrCodeOf(text: string) {
  const [image, setImage] = useState<string | null>(null)

  useEffect(() => {
    let current = true
    void QRCode.toDataURL(text, { width: 384, margin: 2 }).then((drawn) => {
      if (current) {
        setImage(drawn)
      }
    })
    return () => {
      current = false
    }
  }, [text])

  return image
}
