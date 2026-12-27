# 0252. Backspace goes back instead of « [ », and never loses unsaved changes

- Date: 2026-12-05
- Type: architecture
- Status: Accepted
- Supersedes: for the back key, [0245](0245-a-member-goes-back-to-a-card-through-recent-cards-and-a-back-key-not-in-app-tabs.md)
- Implemented by: `apps/front/src/app/layout/global-shortcuts.ts`, `apps/front/src/shared/forms/guarded-form.ts`, the application's forms

## Context

ADR 0245 made « [ » the application's back key. An AZERTY keyboard types « [ » with AltGr. Windows reads AltGr as Ctrl and Alt, and a Mac types « [ » with ⌥ ⇧ (. The shell ignores every key held with a modifier, so « [ » never went back there. The maintainer did not find the key either.

Browsers dropped Backspace as their back key because it lost what the member had typed.

## Decision

- Backspace (« delete » on a Mac) goes back in the tab's history, as « [ » did. « [ » no longer does anything. The help names it « Retour arrière ».
- Like every shell key, it does nothing in a field, where it erases, or in a dialog.
- It does nothing while a form on the page holds unsaved changes. The application's forms use `useGuardedForm`, React Hook Form's `useForm`, which tells the shell whether the form's values differ from its default values. A test refuses `useForm` in the shell.
- On the page the tab opened on, a card or a creation page leads to its list, as its « Retour » does. Any other page stays.

## Consequences

- The back key works on every keyboard layout, without a modifier.
- A new form in the shell must use `useGuardedForm`, or Backspace could leave it with its changes.
- A form that stays shown after its save must open again on the saved values (a new `key`). Otherwise it keeps the member on the page.

## Alternatives considered

None: the maintainer chose Backspace over « [ » when reviewing the shortcut.

## Revisit when

Members lose typed text to Backspace, or ask for « [ » back.
