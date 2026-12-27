import { screen } from '@testing-library/react'

/** What the helper needs of a `userEvent`, whether set up by the test or the default one. */
type AUser = { click: (element: Element) => Promise<unknown> }

/** Opens the sentence's token named `token` (« Canal », « Sens », « Avec »), then chooses `value` in its menu. */
export async function chooseInTheSentence(user: AUser, token: string, value: string) {
  await user.click(screen.getByRole('button', { name: (name) => name.startsWith(`${token} :`) }))
  await user.click(await screen.findByRole('menuitemradio', { name: value }))
}
