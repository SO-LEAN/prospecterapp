import { zodResolver } from '@hookform/resolvers/zod'
import { ArrowDownLeft, ArrowUpRight, Check, ChevronDown, X } from 'lucide-react'
import { type KeyboardEvent, useState } from 'react'
import { Controller, type UseFormReturn, useForm, useFormState, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { applyViolations } from '@/shared/api/problem'
import { Choice, Choices } from '@/shared/forms/choices'
import { FormField } from '@/shared/forms/form-field'
import { SentenceToken } from '@/shared/forms/sentence-token'
import { formatMoment } from '@/shared/lib/format'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { CHANNEL_ICONS } from '@/shared/ui/event/channel'
import { Input } from '@/shared/ui/input'
import { Kbd } from '@/shared/ui/kbd'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { Textarea } from '@/shared/ui/textarea'
import { lastNoted, rememberNoted } from '../last-noted'
import { CHANNELS, DIRECTIONS, directionWordsOf, type ExchangeFacts, isAgreedUpon } from '../queries'
import {
  type ExchangeValues,
  exchangeFields,
  exchangeSchema,
  ITSELF,
  localMoment,
  newExchange,
  personIdOf,
  toExchangeFacts,
} from '../schema'
import { type ChosenFile, FilesField } from './exchange-form'
import { INTERLOCUTOR_ICONS } from './exchange-line'

/** Who the member can choose on an organization's card: the organization itself, or one of its contacts. */
export type Interlocutors = { organization: string; contacts: { id: string; name: string }[] }

type Props = {
  /** Gets the chosen person, null for the organization itself or without a choice, and the files to attach. */
  onSubmit: (facts: ExchangeFacts, personId: string | null, files: File[]) => Promise<unknown>
  onCancel: () => void
  /** Who the exchange is with when there is nobody to choose. */
  name: string
  interlocutors?: Interlocutors
  /** The person a gesture led to, null for the organization itself. By default, the organization's only contact. */
  personId?: string | null
}

type Form = UseFormReturn<ExchangeValues>

const DIRECTION_ICONS = { inbound: ArrowDownLeft, outbound: ArrowUpRight }

/** ⌘ Entrée on a Mac, Ctrl Entrée elsewhere, from any field of the sentence. */
const isTheSavingShortcut = (event: KeyboardEvent) =>
  event.key === 'Enter' && (event.metaKey || event.ctrlKey)

/** The organization's only contact, else the organization itself. */
const proposedPersonOf = (interlocutors: Interlocutors | undefined) =>
  interlocutors?.contacts.length === 1 ? interlocutors.contacts[0]?.id : ITSELF

/**
 * Logs an exchange in one sentence, everything proposed: the channel and the direction of the last exchange logged,
 * the organization's only contact, and now. A call asks whether it was answered. ⌘ Entrée saves.
 */
export function NoteForm({ onSubmit, onCancel, name, interlocutors, personId }: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const [files, setFiles] = useState<ChosenFile[]>([])
  const form = useForm<ExchangeValues>({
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

/** « Appel émis avec Julie Martin, mer. 18 nov. · 10h00 »: each word the member may change opens its choices. */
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

/** The organization itself, or one of its contacts. */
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

/** When the exchange took place, written as every date of the application. It opens the browser's field. */
function MomentToken({ form }: { form: Form }) {
  const { t } = useTranslation()

  return (
    <Controller
      control={form.control}
      name="occurredAt"
      render={({ field }) => {
        const moment = formatMoment(new Date(field.value).toISOString())
        return (
          <Popover>
            <PopoverTrigger asChild>
              <Button
                type="button"
                variant="secondary"
                size="sm"
                aria-label={t('common.token', { name: t('exchanges.occurredAt'), value: moment })}
              >
                {moment}
                <ChevronDown aria-hidden className="opacity-60" />
              </Button>
            </PopoverTrigger>
            <PopoverContent align="start">
              <Input
                type="datetime-local"
                aria-label={t('exchanges.occurredAt')}
                max={localMoment(new Date())}
                {...field}
              />
            </PopoverContent>
          </Popover>
        )
      }}
    />
  )
}

/** « Répondu » or « Pas de réponse », which logs the call as missed. */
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
