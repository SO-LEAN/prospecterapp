import { create } from 'zustand'
import { createJSONStorage, persist } from 'zustand/middleware'

/** The member whose place the super administrator takes: their id, which each request names, and their login email. */
export type ImpersonatedMember = { id: string; loginEmail: string }

type ImpersonationState = {
  member: ImpersonatedMember | null
  start: (member: ImpersonatedMember) => void
  stop: () => void
  /** Names the member by the login email they now sign in with. Without a member, nothing changes. */
  loginEmailChanged: (loginEmail: string) => void
}

/**
 * The member whose place the super administrator takes in this tab (ADR 0262). It is kept in sessionStorage, like the
 * tokens: each tab has its own, and it goes when the tab closes.
 */
export const useImpersonation = create<ImpersonationState>()(
  persist(
    (set) => ({
      member: null,
      start: (member) => set({ member }),
      stop: () => set({ member: null }),
      loginEmailChanged: (loginEmail) =>
        set(({ member }) => ({ member: member && { ...member, loginEmail } })),
    }),
    { name: 'prospecter-impersonation', storage: createJSONStorage(() => sessionStorage) },
  ),
)

/** The header that names, on each request, the member whose place the super administrator takes. */
export const SWITCH_USER = 'X-Switch-User'
