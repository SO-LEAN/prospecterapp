import { zodResolver } from '@hookform/resolvers/zod'
import { ArrowDownLeft, ArrowUpRight, Check, X } from 'lucide-react'
import { type KeyboardEvent, useState } from 'react'
import { Controller, type UseFormReturn, useFormState, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { applyViolations } from '@/shared/api/problem'
import { Choice, Choices } from '@/shared/forms/choices'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { dayAndTimeOf, PastMomentPicker } from '@/shared/forms/past-moment-field'
import { SentenceToken } from '@/shared/forms/sentence-token'
import { formatCalendarDay } from '@/shared/lib/format'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { CHANNEL_ICONS } from '@/shared/ui/event/channel'
import { Kbd } from '@/shared/ui/kbd'
import { Textarea } from '@/shared/ui/textarea'
import { lastNoted, rememberNoted } from '../last-noted'
import { CHANNELS, DIRECTIONS, directionWordsOf, type ExchangeFacts, isAgreedUpon } from '../queries'
import {
  type ExchangeValues,
  exchangeFields,
  exchangeSchema,
  ITSELF,
  newExchange,
  personIdOf,
  toExchangeFacts,
} from '../schema'
import { type ChosenFile, FilesField } from './exchange-form'
import { INTERLOCUTOR_ICONS } from './exchange-line'

export type Interlocutors = { organization: string; contacts: { id: string; name: string }[] }

type Props = {
  onSubmit: (facts: ExchangeFacts, personId: string | null, files: File[]) => Promise<unknown>
  onCancel: () => void
  name: string
  interlocutors?: Interlocutors
  personId?: string | null
}

type Form = UseFormReturn<ExchangeValues>

const DIRECTION_ICONS = { inbound: ArrowDownLeft, outbound: ArrowUpRight }

const isTheSavingShortcut = (event: KeyboardEvent) =>
  event.key === 'Enter' && (event.metaKey || event.ctrlKey)

const proposedPersonOf = (interlocutors: Interlocutors | undefined) =>
  interlocutors?.contacts.length === 1 ? interlocutors.contacts[0]?.id : ITSELF

export function LogForm({ onSubmit, onCancel, name, interlocutors, personId }: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const [files, setFiles] = useState<ChosenFile[]>([])
  const form = useGuardedForm<ExchangeValues>({
    resolver: zodResolver(exchangeSchema),
    defaultValues: {
      ...newExchange(new Date()),
      ...lastNoted(),
      personId: personId === undefined ? proposedPersonOf(interlocutors) : (personId ?? ITSELF),
    },
  })
  const { errors, isSubmitting } = useFormState({ control: form.control })
  const channel = useWatch({ control: form.control, name: 'channel' })

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    const facts = toExchangeFacts(values)
    try {
      await onSubmit(
        facts,
        personIdOf(values),
        files.map(({ file }) => file),
      )
      rememberNoted(facts)
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, exchangeFields))
    }
  })

  return (
    <form
      onSubmit={submit}
      onKeyDown={(event) => {
        if (isTheSavingShortcut(event)) {
          event.preventDefault()
          submit()
        }
      }}
      noValidate
      className="space-y-4"
    >
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}

      <div className="space-y-1">
        <Sentence form={form} name={name} interlocutors={interlocutors} />
        {errors.occurredAt?.message && (
          <p className="text-destructive text-xs">{errors.occurredAt.message}</p>
        )}
      </div>

      {channel === 'call' && <CallResult form={form} />}
      {isAgreedUpon(channel) && channel !== 'call' && (
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" className="size-4 accent-primary" {...form.register('missed')} />
          {t('exchanges.missedLabel')}
        </label>
      )}

      <FormField
        form={form}
        name="text"
        label={t('exchanges.text')}
        optional={t('common.optional')}
        hint={t('exchanges.textHint')}
      >
        <Textarea rows={3} {...form.register('text')} />
      </FormField>

      <FilesField files={files} onChange={setFiles} />

      <div className="flex justify-end gap-2">
        <Button type="button" variant="ghost" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={isSubmitting} aria-keyshortcuts="Meta+Enter Control+Enter">
          {isSubmitting ? t('common.saving') : t('common.save')}
          <Kbd>{t('exchanges.sentence.savingKeys')}</Kbd>
        </Button>
      </div>
    </form>
  )
}

type SentenceProps = { form: Form; name: string; interlocutors?: Interlocutors }

function Sentence({ form, name, interlocutors }: SentenceProps) {
  const { t } = useTranslation()
  const channel = useWatch({ control: form.control, name: 'channel' })

  return (
    <div className="flex flex-wrap items-center gap-2 text-sm">
      <Controller
        control={form.control}
        name="channel"
        render={({ field }) => (
          <SentenceToken
            name={t('exchanges.channel')}
            value={field.value}
            onChange={field.onChange}
            options={CHANNELS.map((value) => ({
              value,
              label: t(`exchanges.channels.${value}`),
              icon: CHANNEL_ICONS[value],
            }))}
          />
        )}
      />
      <Controller
        control={form.control}
        name="direction"
        render={({ field }) => (
          <SentenceToken
            name={t('exchanges.direction')}
            value={field.value}
            onChange={field.onChange}
            options={DIRECTIONS.map((value) => ({
              value,
              label: t(`exchanges.directions.${directionWordsOf(channel)}.${value}`),
              icon: DIRECTION_ICONS[value],
            }))}
          />
        )}
      />
      {interlocutors ? (
        <>
          <span>{t('exchanges.sentence.withWhom')}</span>
          <PersonToken form={form} interlocutors={interlocutors} />
        </>
      ) : (
        <span>{t('exchanges.sentence.withThem', { name })}</span>
      )}
      <MomentToken form={form} />
    </div>
  )
}

function PersonToken({ form, interlocutors }: { form: Form; interlocutors: Interlocutors }) {
  const { t } = useTranslation()

  return (
    <Controller
      control={form.control}
      name="personId"
      render={({ field }) => (
        <SentenceToken
          name={t('exchanges.sentence.with')}
          value={field.value}
          onChange={field.onChange}
          options={[
            { value: ITSELF, label: interlocutors.organization, icon: INTERLOCUTOR_ICONS.organization },
            ...interlocutors.contacts.map((contact) => ({
              value: contact.id,
              label: contact.name,
              icon: INTERLOCUTOR_ICONS.person,
            })),
          ]}
        />
      )}
    />
  )
}

function MomentToken({ form }: { form: Form }) {
  const { t } = useTranslation()
  const { day, time } = dayAndTimeOf(useWatch({ control: form.control, name: 'occurredAt' }))

  return (
    <PastMomentPicker
      form={form}
      name="occurredAt"
      look="token"
      aria-label={t('common.token', {
        name: t('exchanges.occurredAt'),
        value: formatCalendarDay(day, new Date(), time),
      })}
    />
  )
}

function CallResult({ form }: { form: Form }) {
  const { t } = useTranslation()

  return (
    <Controller
      control={form.control}
      name="missed"
      render={({ field }) => (
        <Choices legend={t('exchanges.sentence.result')}>
          <Choice
            name={field.name}
            icon={Check}
            label={t('exchanges.sentence.answered')}
            value="answered"
            checked={!field.value}
            onChange={() => field.onChange(false)}
          />
          <Choice
            name={field.name}
            icon={X}
            label={t('exchanges.sentence.unanswered')}
            value="unanswered"
            checked={field.value}
            onChange={() => field.onChange(true)}
          />
        </Choices>
      )}
    />
  )
}
