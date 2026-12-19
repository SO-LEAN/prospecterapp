import { useSuspenseQuery } from '@tanstack/react-query'
import { useState } from 'react'
import type { UseFormSetError } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import type { Link } from '@/shared/api/commands'
import { fileBody } from '@/shared/api/upload'
import { confirmedTwice, newPassword, PASSWORD_MINIMUM_LENGTH } from '@/shared/auth/password-rule'
import { isPasswordRefused, isTooManyAttempts, isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import {
  AddressFields,
  addressFields,
  addressSchema,
  toAddress,
  toAddressValues,
} from '@/shared/forms/address'
import { FormField } from '@/shared/forms/form-field'
import {
  LegalIdentityFields,
  legalIdentityFields,
  legalIdentitySchema,
  toLegalIdentity,
  toLegalIdentityValues,
} from '@/shared/forms/legal-identity'
import {
  PersonContactDetailsFields,
  personContactDetailsSchema,
  toPersonContactDetails,
  toPersonContactDetailsValues,
} from '@/shared/forms/person-contact-details'
import {
  PersonNameFields,
  personNameFields,
  personNameSchema,
  toPersonName,
  toPersonNameValues,
} from '@/shared/forms/person-name'
import { SectionForm } from '@/shared/forms/section-form'
import { i18n } from '@/shared/i18n'
import { addressLines } from '@/shared/lib/address'
import { countryName } from '@/shared/lib/countries'
import { initials } from '@/shared/lib/format'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { Detail } from '@/shared/ui/detail'
import { EditableSection } from '@/shared/ui/editable-section'
import { EmptyValue } from '@/shared/ui/empty-value'
import { ExternalLinks } from '@/shared/ui/external-links'
import { ImageUpload } from '@/shared/ui/form/image-upload'
import { Input } from '@/shared/ui/input'
import { PasswordInput } from '@/shared/ui/password-input'
import { useUndoable } from '@/shared/ui/undo-toast'
import { ExplainedUnlocatedBadge } from '@/shared/ui/unlocated-badge'
import { myName } from '../me'
import {
  type Account,
  useChangeMyContactDetails,
  useChangeMyLoginEmail,
  useChangeMyName,
  useChangeMyOrganizationLogo,
  useChangeMyPassword,
  useChangeMyPicture,
  useRelocateMyOrganization,
  useRemoveMyOrganizationLogo,
  useReviseMyOrganizationIdentity,
  useSetTheMembersPassword,
} from '../mutations'
import { signInQuery } from '../queries'

const myContactDetailsFields = ['phoneNumber', 'language', 'links'] as const
const loginEmailSchema = z.object({ email: z.email({ error: () => i18n.t('validation.email') }) })
const passwordChangeSchema = confirmedTwice(
  z.object({
    currentPassword: z.string().min(1, { error: () => i18n.t('validation.required') }),
    password: newPassword(),
    passwordConfirmation: z.string(),
  }),
)

type PasswordChangeValues = z.infer<typeof passwordChangeSchema>

const newPasswordSchema = confirmedTwice(
  z.object({ password: newPassword(), passwordConfirmation: z.string() }),
)

const isWrongCurrentPassword = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'NotAuthorizedException'

/**
 * Tells why the user pool refused to change the password: on the field it is about, or else above the form. Too many
 * wrong passwords are a `NotAuthorizedException` too, so they come first.
 */
function passwordChangeRefusal(error: unknown, setError: UseFormSetError<PasswordChangeValues>) {
  if (isTooManyAttempts(error)) {
    return [i18n.t('signIn.tooManyAttempts')]
  }
  if (isWrongCurrentPassword(error)) {
    setError('currentPassword', { message: i18n.t('account.wrongCurrentPassword') })
    return []
  }
  if (isPasswordRefused(error)) {
    setError('password', { message: i18n.t('passwordRule', { min: PASSWORD_MINIMUM_LENGTH }) })
    return []
  }
  return [i18n.t('account.passwordChangeFailed')]
}

export function PictureSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const change = useChangeMyPicture()
  const { changeMyPicture } = account._links

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('account.sections.picture')}</CardTitle>
      </CardHeader>
      <CardContent>
        <ImageUpload
          shape="circle"
          imageUrl={account.picture?.mediumUrl}
          alt={myName(account)}
          label={t('account.changePicture')}
          pending={change.isPending}
          onUpload={
            changeMyPicture
              ? (file) => change.mutate({ link: changeMyPicture, ...fileBody(file) })
              : undefined
          }
          fallback={
            <span className="font-semibold text-2xl text-muted-foreground">{initials(myName(account))}</span>
          }
        />
      </CardContent>
    </Card>
  )
}

export function NameSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const change = useChangeMyName()

  return (
    <EditableSection
      title={t('account.sections.name')}
      editable={Boolean(account._links.changeMyName)}
      editor={(close) => (
        <SectionForm
          schema={personNameSchema}
          defaultValues={toPersonNameValues(account.name)}
          fields={personNameFields}
          save={(values) =>
            change.mutateAsync({ link: account._links.changeMyName, body: toPersonName(values) })
          }
          onDone={close}
        >
          {(form) => <PersonNameFields form={form} />}
        </SectionForm>
      )}
    >
      <Detail label={t('fields.firstName')} invitation={t('fields.invitations.firstName')} field="firstName">
        {account.name.firstName}
      </Detail>
      <Detail label={t('fields.lastName')} invitation={t('fields.invitations.lastName')} field="lastName">
        {account.name.lastName}
      </Detail>
    </EditableSection>
  )
}

export function LoginEmailSection() {
  const { t } = useTranslation()
  const { data: signIn } = useSuspenseQuery(signInQuery())
  const change = useChangeMyLoginEmail()

  return (
    <EditableSection
      title={t('account.sections.loginEmail')}
      editable={Boolean(signIn._links.changeMyLoginEmail)}
      editor={(close) => (
        <SectionForm
          schema={loginEmailSchema}
          defaultValues={{ email: signIn.loginEmail }}
          fields={['email']}
          save={(values) => change.mutateAsync({ link: signIn._links.changeMyLoginEmail, body: values })}
          onDone={close}
        >
          {(form) => (
            <FormField form={form} name="email" label={t('fields.loginEmail')}>
              <Input type="email" autoComplete="username" {...form.register('email')} />
            </FormField>
          )}
        </SectionForm>
      )}
    >
      <Detail label={t('fields.loginEmail')}>{signIn.loginEmail}</Detail>
    </EditableSection>
  )
}

/** My contact details but my email: it is the one I sign in with, changed from « Connexion », and is sent back as it is. */
export function ContactDetailsSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const change = useChangeMyContactDetails()
  const contact = account.contactDetails

  return (
    <EditableSection
      title={t('account.sections.contactDetails')}
      editable={Boolean(account._links.changeMyContactDetails)}
      editor={(close) => (
        <SectionForm
          schema={personContactDetailsSchema}
          defaultValues={toPersonContactDetailsValues(contact)}
          fields={myContactDetailsFields}
          save={(values) =>
            change.mutateAsync({
              link: account._links.changeMyContactDetails,
              body: toPersonContactDetails(values),
            })
          }
          onDone={close}
        >
          {(form) => <PersonContactDetailsFields form={form} withEmail={false} />}
        </SectionForm>
      )}
    >
      <Detail
        label={t('fields.phoneNumber')}
        invitation={t('fields.invitations.phoneNumber')}
        field="phoneNumber"
      >
        {contact.phoneNumber}
      </Detail>
      <Detail label={t('fields.language')} invitation={t('fields.invitations.language')} field="language">
        {countryName(contact.language)}
      </Detail>
      <Detail label={t('fields.links')} invitation={t('fields.invitations.links')} field="links">
        {contact.links.length > 0 && <ExternalLinks links={contact.links} masked={false} />}
      </Detail>
    </EditableSection>
  )
}

/**
 * Any member signed in changes their password on the user pool, which needs the current one. In a member's place, the
 * super administrator sets a new one through the API instead, which their sign-in links.
 */
export function PasswordSection() {
  const { data: signIn } = useSuspenseQuery(signInQuery())

  return signIn._links.setMyPassword ? (
    <NewPasswordSection link={signIn._links.setMyPassword} />
  ) : (
    <PasswordChangeSection />
  )
}

/** The member's new password, typed twice, which the super administrator in their place sets without the current one. */
function NewPasswordSection({ link }: { link: Link }) {
  const { t } = useTranslation()
  const set = useSetTheMembersPassword()

  return (
    <EditableSection
      title={t('account.sections.password')}
      editable
      editor={(close) => (
        <SectionForm
          schema={newPasswordSchema}
          defaultValues={{ password: '', passwordConfirmation: '' }}
          fields={['password', 'passwordConfirmation']}
          columns={1}
          save={({ password }) => set.mutateAsync({ link, body: { password } })}
          onDone={close}
        >
          {(form) => (
            <>
              <FormField form={form} name="password" label={t('fields.password')}>
                <PasswordInput
                  label={t('fields.password')}
                  autoComplete="new-password"
                  {...form.register('password')}
                />
              </FormField>
              <FormField form={form} name="passwordConfirmation" label={t('fields.passwordConfirmation')}>
                <PasswordInput
                  label={t('fields.passwordConfirmation')}
                  autoComplete="new-password"
                  {...form.register('passwordConfirmation')}
                />
              </FormField>
            </>
          )}
        </SectionForm>
      )}
    >
      <p className="text-muted-foreground">••••••••</p>
    </EditableSection>
  )
}

function PasswordChangeSection() {
  const { t } = useTranslation()
  const change = useChangeMyPassword()

  return (
    <EditableSection
      title={t('account.sections.password')}
      editable
      editor={(close) => (
        <SectionForm
          schema={passwordChangeSchema}
          defaultValues={{ currentPassword: '', password: '', passwordConfirmation: '' }}
          fields={['currentPassword', 'password', 'passwordConfirmation']}
          columns={1}
          save={(values) => change.mutateAsync(values)}
          onDone={close}
          refusalOf={passwordChangeRefusal}
        >
          {(form) => (
            <>
              <FormField form={form} name="currentPassword" label={t('fields.currentPassword')}>
                <PasswordInput
                  label={t('fields.currentPassword')}
                  autoComplete="current-password"
                  {...form.register('currentPassword')}
                />
              </FormField>
              <FormField form={form} name="password" label={t('fields.password')}>
                <PasswordInput
                  label={t('fields.password')}
                  autoComplete="new-password"
                  {...form.register('password')}
                />
              </FormField>
              <FormField form={form} name="passwordConfirmation" label={t('fields.passwordConfirmation')}>
                <PasswordInput
                  label={t('fields.passwordConfirmation')}
                  autoComplete="new-password"
                  {...form.register('passwordConfirmation')}
                />
              </FormField>
            </>
          )}
        </SectionForm>
      )}
    >
      <p className="text-muted-foreground">••••••••</p>
    </EditableSection>
  )
}

export function MyOrganizationIdentitySection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const revise = useReviseMyOrganizationIdentity()
  const identity = account.organization.legalIdentity

  return (
    <EditableSection
      title={t('account.sections.organizationIdentity')}
      editable={Boolean(account._links.reviseMyOrganizationIdentity)}
      editor={(close) => (
        <SectionForm
          schema={legalIdentitySchema}
          defaultValues={toLegalIdentityValues(identity)}
          fields={legalIdentityFields}
          save={(values) =>
            revise.mutateAsync({
              link: account._links.reviseMyOrganizationIdentity,
              body: toLegalIdentity(values),
            })
          }
          onDone={close}
        >
          {(form) => <LegalIdentityFields form={form} withType={false} />}
        </SectionForm>
      )}
    >
      <Detail
        label={t('fields.corporateName')}
        invitation={t('fields.invitations.corporateName')}
        field="corporateName"
      >
        {identity.corporateName}
      </Detail>
      <Detail label={t('fields.form')} invitation={t('fields.invitations.form')} field="form">
        {identity.form}
      </Detail>
    </EditableSection>
  )
}

export function MyOrganizationAddressSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const relocate = useRelocateMyOrganization()
  const { address, location } = account.organization
  const lines = addressLines(address)

  return (
    <EditableSection
      title={t('account.sections.organizationAddress')}
      editable={Boolean(account._links.relocateMyOrganization)}
      editor={(close) => (
        <SectionForm
          schema={addressSchema}
          defaultValues={toAddressValues(address)}
          fields={addressFields}
          save={(values) =>
            relocate.mutateAsync({ link: account._links.relocateMyOrganization, body: toAddress(values) })
          }
          onDone={close}
        >
          {(form) => <AddressFields form={form} />}
        </SectionForm>
      )}
    >
      {lines.length > 0 ? (
        <div className="flex flex-wrap items-start justify-between gap-2">
          <address className="not-italic">
            {lines.map((line) => (
              <div key={line}>{line}</div>
            ))}
          </address>
          {!location && <ExplainedUnlocatedBadge />}
        </div>
      ) : (
        <p>
          <EmptyValue invitation={t('fields.invitations.address')} />
        </p>
      )}
      <p className="text-muted-foreground text-sm">{t('account.organizationAddressHint')}</p>
    </EditableSection>
  )
}

export function MyOrganizationLogoSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const change = useChangeMyOrganizationLogo()
  const removal = useMyOrganizationLogoRemoval()
  const { changeMyOrganizationLogo, removeMyOrganizationLogo } = account._links
  const name = account.organization.legalIdentity.corporateName ?? ''

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('account.sections.organizationLogo')}</CardTitle>
      </CardHeader>
      <CardContent>
        <ImageUpload
          imageUrl={removal.leaving ? undefined : account.organization.logo?.mediumUrl}
          alt={name}
          label={t('account.changeLogo')}
          pending={change.isPending || removal.isPending}
          onUpload={
            changeMyOrganizationLogo
              ? (file) => change.mutate({ link: changeMyOrganizationLogo, ...fileBody(file) })
              : undefined
          }
          onRemove={
            removeMyOrganizationLogo && !removal.leaving
              ? () => removal.remove(removeMyOrganizationLogo)
              : undefined
          }
          removeLabel={t('account.removeLogo')}
          fallback={<span className="font-semibold text-2xl text-muted-foreground">{initials(name)}</span>}
        />
      </CardContent>
    </Card>
  )
}

/**
 * Removes my organization's logo once its toast can no longer undo it. Until then the logo is hidden. It comes back on
 * « Annuler » or when the API refuses. Once the API answers, the section shows the account it returns.
 */
function useMyOrganizationLogoRemoval() {
  const { t } = useTranslation()
  const remove = useRemoveMyOrganizationLogo()
  const undoable = useUndoable()
  const [leaving, setLeaving] = useState(false)
  const back = () => setLeaving(false)

  return {
    leaving,
    isPending: remove.isPending,
    remove: (link: Link) => {
      setLeaving(true)
      undoable(t('account.logoRemoved'), () => remove.mutate({ link }, { onSettled: back }), back)
    },
  }
}
