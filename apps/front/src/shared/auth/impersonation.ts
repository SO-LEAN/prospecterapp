import { create } from 'zustand'
import { createJSONStorage, persist } from 'zustand/middleware'

export type ImpersonatedMember = { id: string; loginEmail: string }

type ImpersonationState = {
  member: ImpersonatedMember | null
  start: (member: ImpersonatedMember) => void
  stop: () => void
  /** Without a member, nothing changes. */
  loginEmailChanged: (loginEmail: string) => void
}

/** Kept in sessionStorage, like the tokens: each tab has its own (ADR 0262). */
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

export const SWITCH_USER = 'X-Switch-User'
