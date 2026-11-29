import { render, screen, waitFor } from '@testing-library/react'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { describe, expect, it } from 'vitest'
import { type Civility, CivilityField, UNKNOWN_CIVILITY } from './civility'

function ATitleWithTheCursor() {
  const form = useForm<{ title: Civility }>({ defaultValues: { title: UNKNOWN_CIVILITY } })
  useEffect(() => {
    form.setFocus('title')
  }, [form])
  return <CivilityField form={form} name="title" />
}

describe('the title list', () => {
  it('takes the cursor when its form puts it in the field', async () => {
    render(<ATitleWithTheCursor />)

    await waitFor(() => expect(screen.getByRole('combobox', { name: /^Civilité/ })).toHaveFocus())
  })
})
