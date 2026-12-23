export type NotificationsPermission = NotificationPermission | 'unsupported'

const canNotify = () => typeof window !== 'undefined' && 'Notification' in window

export function notificationsPermission(): NotificationsPermission {
  return canNotify() ? Notification.permission : 'unsupported'
}

/** The browser remembers a refusal. */
export async function askToNotify(): Promise<NotificationsPermission> {
  return canNotify() ? Notification.requestPermission() : 'unsupported'
}

export function notify(title: string, body: string, onClick?: () => void) {
  const notification = new Notification(title, { body })
  if (onClick) {
    notification.onclick = () => {
      window.focus()
      onClick()
      notification.close()
    }
  }
}
