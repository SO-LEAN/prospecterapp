import { useCanGoBack, useRouter } from '@tanstack/react-router'

/** Going back keeps a form's opening page from stacking again. Without history, it goes to `fallback`. */
export function useGoBack(fallback: () => unknown) {
  const router = useRouter()
  const canGoBack = useCanGoBack()

  return () => {
    if (canGoBack) {
      router.history.back()
    } else {
      void fallback()
    }
  }
}
