import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { Detail } from '@/shared/ui/detail'
import { EditableSection } from '@/shared/ui/editable-section'
import { expectTheFieldsInOneColumn, expectTheFieldsInTwoColumnsFromASmallScreen } from '@/test/form-columns'
import {
  ContactDetailsFields,
  contactDetailsFields,
  contactDetailsSchema,
  toContactDetails,
} from './contact-details'
import { SectionForm } from './section-form'

function renderSection(save = vi.fn().mockResolvedValue(undefined), editable = true) {
  render(
    <EditableSection
      title="Coordonnées"
      editable={editable}
      editor={(close) => (
        <SectionForm
          schema={contactDetailsSchema}
          defaultValues={{ email: 'contact@acme.test', phoneNumber: '', language: null }}
          fields={contactDetailsFields}
          save={(values) => save(toContactDetails(values))}
          onDone={close}
        >
          {(form) => <ContactDetailsFields form={form} />}
        </SectionForm>
      )}
    >
      <Detail label="E-mail">contact@acme.test</Detail>
      <Detail label="Téléphone" invitation="Ajouter un téléphone" field="phoneNumber">
        {null}
      </Detail>
    </EditableSection>,
  )
  return { save, user: userEvent.setup() }
}

describe('an editable section', () => {
  it('sends only its own part, then shows it again', async () => {
    const { save, user } = renderSection()

    await user.click(screen.getByRole('button', { name: 'Modifier : Coordonnées' }))
    await user.type(screen.getByLabelText(/^Téléphone/), '0388000000')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(save).toHaveBeenCalledWith({
      email: 'contact@acme.test',
      phoneNumber: '0388000000',
      language: null,
    })
    expect(await screen.findByRole('button', { name: 'Modifier : Coordonnées' })).toBeInTheDocument()
  })

  it('says it is saving while the API has not answered', async () => {
    const { user } = renderSection(vi.fn().mockReturnValue(new Promise(() => undefined)))

    await user.click(screen.getByRole('button', { name: 'Modifier : Coordonnées' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByRole('button', { name: 'Enregistrement…' })).toBeDisabled()
  })

  it('stays open with the API violations on its fields', async () => {
    const { user } = renderSection(
      vi.fn().mockRejectedValue({
        title: 'Validation Failed',
        status: 422,
        detail: 'This e-mail address is already in use',
        violations: [{ propertyPath: 'email', title: 'This e-mail address is already in use' }],
      }),
    )

    await user.click(screen.getByRole('button', { name: 'Modifier : Coordonnées' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('This e-mail address is already in use')).toBeInTheDocument()
    expect(screen.getByLabelText('E-mail')).toHaveAttribute('aria-invalid', 'true')
  })

  it('puts the cursor in its first field when the member edits it', async () => {
    const { user } = renderSection()

    await user.click(screen.getByRole('button', { name: /^Modifier.*Coordonnées$/ }))

    await waitFor(() => expect(screen.getByLabelText('E-mail')).toHaveFocus())
  })

  it('puts the cursor in its first field outside an editable section too', async () => {
    render(
      <SectionForm
        schema={contactDetailsSchema}
        defaultValues={{ email: '', phoneNumber: '', language: null }}
        fields={contactDetailsFields}
        save={vi.fn()}
        onDone={vi.fn()}
      >
        {(form) => <ContactDetailsFields form={form} />}
      </SectionForm>,
    )

    await waitFor(() => expect(screen.getByLabelText('E-mail')).toHaveFocus())
  })

  it('puts the cursor in the field an invitation names', async () => {
    const { user } = renderSection()

    await user.click(screen.getByRole('button', { name: 'Ajouter un téléphone' }))

    await waitFor(() => expect(screen.getByLabelText(/^Téléphone/)).toHaveFocus())
  })

  it('can be left without saving', async () => {
    const { save, user } = renderSection()

    await user.click(screen.getByRole('button', { name: 'Modifier : Coordonnées' }))
    await user.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(save).not.toHaveBeenCalled()
    expect(screen.getByText('contact@acme.test')).toBeInTheDocument()
  })

  it('saves on the revision of the record read when it opened, not on one read since', async () => {
    const save = vi.fn().mockResolvedValue(undefined)
    const theSection = (revision: number) => (
      <EditableSection
        title="Coordonnées"
        editable
        editor={(close) => (
          <SectionForm
            schema={contactDetailsSchema}
            defaultValues={{ email: 'contact@acme.test', phoneNumber: '', language: null }}
            fields={contactDetailsFields}
            revision={revision}
            save={(values, readRevision) => save(toContactDetails(values), readRevision)}
            onDone={close}
          >
            {(form) => <ContactDetailsFields form={form} />}
          </SectionForm>
        )}
      >
        contact@acme.test
      </EditableSection>
    )
    const { rerender } = render(theSection(1))
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: 'Modifier : Coordonnées' }))
    rerender(theSection(2))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(save).toHaveBeenCalledWith(expect.anything(), 1)
  })

  it('cannot be changed when the API does not offer it', () => {
    renderSection(vi.fn(), false)

    expect(screen.queryByRole('button', { name: 'Modifier : Coordonnées' })).not.toBeInTheDocument()
    expect(screen.getByText('contact@acme.test')).toBeInTheDocument()
  })

  it('closes its open form when the API no longer offers the change', async () => {
    const theSection = (editable: boolean) => (
      <EditableSection
        title="Coordonnées"
        editable={editable}
        editor={(close) => (
          <SectionForm
            schema={contactDetailsSchema}
            defaultValues={{ email: 'contact@acme.test', phoneNumber: '', language: null }}
            fields={contactDetailsFields}
            save={vi.fn()}
            onDone={close}
          >
            {(form) => <ContactDetailsFields form={form} />}
          </SectionForm>
        )}
      >
        contact@acme.test
      </EditableSection>
    )
    const { rerender } = render(theSection(true))
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: /^Modifier.*Coordonnées$/ }))
    rerender(theSection(false))

    expect(screen.queryByRole('button', { name: 'Enregistrer' })).not.toBeInTheDocument()
    expect(screen.getByText('contact@acme.test')).toBeInTheDocument()
  })

  it('lays its fields side by side from a small screen up', async () => {
    const { user } = renderSection()

    await user.click(screen.getByRole('button', { name: /^Modifier.*Coordonnées$/ }))

    expectTheFieldsInTwoColumnsFromASmallScreen()
  })

  it('lays its fields in one column where its place is narrow', () => {
    render(
      <SectionForm
        schema={contactDetailsSchema}
        defaultValues={{ email: '', phoneNumber: '', language: null }}
        fields={contactDetailsFields}
        columns={1}
        save={vi.fn()}
        onDone={vi.fn()}
      >
        {(form) => <ContactDetailsFields form={form} />}
      </SectionForm>,
    )

    expectTheFieldsInOneColumn()
  })
})
