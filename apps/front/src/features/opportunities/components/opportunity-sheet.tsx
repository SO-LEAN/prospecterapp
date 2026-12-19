import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery } from '@tanstack/react-query'
import { Trash2 } from 'lucide-react'
import { useId, useState } from 'react'
import { Controller } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { exchangeQuery } from '@/features/exchanges/queries'
import type { Link } from '@/shared/api/commands'
import { applyViolations } from '@/shared/api/problem'
import { DateField } from '@/shared/forms/date-field'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { formatCalendarDay, formatEuros, formatMoment } from '@/shared/lib/format'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Confirmation } from '@/shared/ui/confirmation'
import { Detail } from '@/shared/ui/detail'
import { Input } from '@/shared/ui/input'
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/shared/ui/sheet'
import { Skeleton } from '@/shared/ui/skeleton'
import { Textarea } from '@/shared/ui/textarea'
import { useEraseOpportunity, useReviseOpportunity, useUnlinkExchange } from '../mutations'
import { type Opportunity, opportunityQuery, partyName, personName } from '../queries'
import { type RevisionValues, revisionFields, revisionOf, revisionSchema, toRevisionInput } from '../schema'

type Props = { id: string | undefined; onClose: () => void }

/** The opportunity of a card opened from the pipeline: its deal, its engagement and its timeline, which it corrects. */
export function OpportunitySheet({ id, onClose }: Props) {
  return (
    <Sheet open={id !== undefined} onOpenChange={(open) => !open && onClose()}>
      <SheetContent className="w-full gap-0 overflow-y-auto sm:max-w-md">
        {id !== undefined && <OpportunityOpened id={id} onErased={onClose} />}
      </SheetContent>
    </Sheet>
  )
}

function OpportunityOpened({ id, onErased }: { id: string; onErased: () => void }) {
  const { t } = useTranslation()
  const { data: opportunity } = useQuery(opportunityQuery(id))
  const [correcting, setCorrecting] = useState(false)

  if (!opportunity) return <Skeleton className="m-4 h-40" />

  return (
    <>
      <SheetHeader>
        <SheetTitle>{opportunity.name}</SheetTitle>
        <SheetDescription>
          {opportunity.outcome
            ? t(`pipeline.${opportunity.outcome}`)
            : t(`pipeline.stages.${opportunity.stage}`)}
        </SheetDescription>
      </SheetHeader>
      <div className="space-y-6 px-4 pb-4 text-sm">
        {correcting ? (
          <CorrectionForm opportunity={opportunity} onDone={() => setCorrecting(false)} />
        ) : (
          <Deal opportunity={opportunity} onCorrect={() => setCorrecting(true)} />
        )}
        <OpportunityTimeline opportunity={opportunity} />
        {opportunity._links.erase && (
          <EraseOpportunity name={opportunity.name} link={opportunity._links.erase} onErased={onErased} />
        )}
      </div>
    </>
  )
}

/** Erasing an opportunity cannot be undone, so the member confirms it first. */
function EraseOpportunity({ name, link, onErased }: { name: string; link: Link; onErased: () => void }) {
  const { t } = useTranslation()
  const erase = useEraseOpportunity()
  const [confirming, setConfirming] = useState(false)

  return (
    <>
      <Button type="button" variant="outline" size="sm" onClick={() => setConfirming(true)}>
        <Trash2 aria-hidden /> {t('pipeline.sheet.erase')}
      </Button>
      <Confirmation
        open={confirming}
        onOpenChange={setConfirming}
        title={t('pipeline.sheet.eraseTitle', { name })}
        description={t('pipeline.sheet.eraseDescription')}
        keep={t('common.cancel')}
        confirm={t('pipeline.sheet.eraseConfirm')}
        onConfirm={() => erase.mutate({ link }, { onSuccess: onErased })}
      />
    </>
  )
}

function Deal({ opportunity, onCorrect }: { opportunity: Opportunity; onCorrect: () => void }) {
  const { t } = useTranslation()

  return (
    <section className="space-y-1">
      <Detail label={t('pipeline.sheet.organization')}>{partyName(opportunity.organization, t)}</Detail>
      <Detail label={t('pipeline.sheet.interlocutor')}>
        {opportunity.interlocutor ? personName(opportunity.interlocutor) : t('pipeline.sheet.none')}
      </Detail>
      <Detail label={t('pipeline.sheet.endClient')}>
        {opportunity.endClient ? partyName(opportunity.endClient, t) : t('pipeline.sheet.none')}
      </Detail>
      <Detail label={t('pipeline.sheet.dailyRate')}>
        {typeof opportunity.dailyRate === 'number' && formatEuros(opportunity.dailyRate)}
      </Detail>
      <Detail label={t('pipeline.sheet.startsOn')}>
        {opportunity.startsOn && formatCalendarDay(opportunity.startsOn)}
      </Detail>
      <Detail label={t('pipeline.sheet.days')}>
        {typeof opportunity.days === 'number' && t('pipeline.sheet.daysCount', { count: opportunity.days })}
      </Detail>
      <Detail label={t('pipeline.sheet.estimatedAmount')}>
        {typeof opportunity.estimatedAmount === 'number' && formatEuros(opportunity.estimatedAmount)}
      </Detail>
      {opportunity.notes && <Notes notes={opportunity.notes} />}
      {opportunity._links.revise && (
        <Button type="button" variant="outline" size="sm" onClick={onCorrect}>
          {t('pipeline.sheet.correct')}
        </Button>
      )}
    </section>
  )
}

/** The free text that keeps the opportunity's context, its lines as the member wrote them. */
function Notes({ notes }: { notes: string }) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <section aria-labelledby={title} className="space-y-1 py-1">
      <h4 id={title} className="text-muted-foreground">
        {t('pipeline.sheet.notes')}
      </h4>
      <p className="whitespace-pre-line break-words">{notes}</p>
    </section>
  )
}

/**
 * Each stage the opportunity entered, in order, and when, then how it was closed, the exchange it came from and the
 * exchanges linked to it.
 */
export function OpportunityTimeline({ opportunity }: { opportunity: Opportunity }) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <section className="space-y-2">
      <h3 id={title} className="font-semibold">
        {t('pipeline.sheet.timeline')}
      </h3>
      <ol aria-labelledby={title} className="space-y-2 border-l pl-4">
        {opportunity.timeline.map((entry) => (
          <li key={entry.enteredAt} className="flex flex-col">
            <span className="font-medium">{t(`pipeline.stages.${entry.stage}`)}</span>
            <span className="text-muted-foreground text-xs">
              {t('pipeline.sheet.enteredOn', { moment: formatMoment(entry.enteredAt) })}
            </span>
          </li>
        ))}
        {opportunity.outcome && opportunity.closedAt && (
          <li className="flex flex-col">
            <span className="font-medium">{t(`pipeline.${opportunity.outcome}`)}</span>
            <span className="text-muted-foreground text-xs">
              {opportunity.lossReason
                ? t('pipeline.sheet.lostOn', {
                    moment: formatMoment(opportunity.closedAt),
                    reason: t(`lossReasons.${opportunity.lossReason}`),
                  })
                : t('pipeline.sheet.closedOn', { moment: formatMoment(opportunity.closedAt) })}
            </span>
          </li>
        )}
      </ol>
      {opportunity.openedFrom && <OpeningExchange id={opportunity.openedFrom} />}
      <LinkedExchanges exchanges={opportunity.exchanges} />
    </section>
  )
}

/** The exchanges linked to the opportunity, in the order they were linked, each one unlinked by its own link. */
function LinkedExchanges({ exchanges }: { exchanges: Opportunity['exchanges'] }) {
  const { t } = useTranslation()
  const title = useId()

  if (exchanges.length === 0) return null

  return (
    <>
      <h4 id={title} className="font-medium">
        {t('pipeline.sheet.exchanges')}
      </h4>
      <ul aria-labelledby={title} className="space-y-1">
        {exchanges.map((exchange) => (
          <LinkedExchange key={exchange.id} exchange={exchange} />
        ))}
      </ul>
    </>
  )
}

/** A linked exchange, named by its channel and its moment once read, while an organization still keeps it. */
function LinkedExchange({ exchange }: { exchange: Opportunity['exchanges'][number] }) {
  const { t } = useTranslation()
  const { data: read } = useQuery({ ...exchangeQuery(exchange.id), retry: false })
  const unlink = useUnlinkExchange()

  if (!read) return null

  return (
    <li className="flex items-center justify-between gap-2">
      <span>
        {t('pipeline.sheet.linkedExchange', {
          channel: t(`exchanges.channels.${read.channel}`),
          moment: formatMoment(read.occurredAt),
        })}
      </span>
      {exchange._links.unlink && (
        <Button
          type="button"
          variant="ghost"
          size="sm"
          disabled={unlink.isPending}
          onClick={() => unlink.mutate({ link: exchange._links.unlink })}
        >
          {t('pipeline.sheet.unlink')}
        </Button>
      )}
    </li>
  )
}

/** The exchange the opportunity was opened from, while an organization still keeps it. */
function OpeningExchange({ id }: { id: string }) {
  const { t } = useTranslation()
  const { data: exchange } = useQuery({ ...exchangeQuery(id), retry: false })

  if (!exchange) return null

  return (
    <p className="text-muted-foreground text-xs">
      {t('pipeline.sheet.openedFrom', { moment: formatMoment(exchange.occurredAt) })}
    </p>
  )
}

/** Corrects the opportunity's name, engagement and notes. Its end client and its interlocutor stay as they are. */
function CorrectionForm({ opportunity, onDone }: { opportunity: Opportunity; onDone: () => void }) {
  const { t } = useTranslation()
  const revise = useReviseOpportunity()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<RevisionValues>({
    resolver: zodResolver(revisionSchema),
    defaultValues: revisionOf(opportunity),
  })

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await revise.mutateAsync({
        link: opportunity._links.revise,
        body: toRevisionInput(values, opportunity),
      })
      onDone()
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, revisionFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-3">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}
      <FormField form={form} name="name" label={t('pipeline.sheet.form.name')}>
        <Input {...form.register('name')} />
      </FormField>
      <FormField
        form={form}
        name="dailyRate"
        label={t('pipeline.sheet.form.dailyRate')}
        optional={t('common.optional')}
      >
        <Input inputMode="decimal" {...form.register('dailyRate')} />
      </FormField>
      <Controller
        control={form.control}
        name="startsOn"
        render={({ field }) => (
          <FormField
            form={form}
            name="startsOn"
            label={t('pipeline.sheet.form.startsOn')}
            optional={t('common.optional')}
          >
            <DateField day={field.value} onDayChange={field.onChange} />
          </FormField>
        )}
      />
      <FormField
        form={form}
        name="days"
        label={t('pipeline.sheet.form.days')}
        optional={t('common.optional')}
      >
        <Input inputMode="numeric" {...form.register('days')} />
      </FormField>
      <FormField
        form={form}
        name="notes"
        label={t('pipeline.sheet.form.notes')}
        optional={t('common.optional')}
      >
        <Textarea rows={4} {...form.register('notes')} />
      </FormField>
      <div className="flex gap-2">
        <Button type="submit" disabled={form.formState.isSubmitting}>
          {t('common.save')}
        </Button>
        <Button type="button" variant="outline" onClick={onDone}>
          {t('common.cancel')}
        </Button>
      </div>
    </form>
  )
}
