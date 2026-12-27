# language: fr
@PushExchange @RetryPush
Fonctionnalité: Chaque étape de la poussée d'un échange enregistre son événement
  En tant que mainteneur
  Je veux que chaque étape de la poussée d'un échange dans Google enregistre son événement, même quand aucun contexte ne le lit encore
  Afin qu'un autre contexte puisse réagir à une création comme à une suppression
  L'événement porte le moment de la commande, et le membre qui a relancé la poussée, ou personne quand elle réagit à un échange qui change
  Une poussée refusée porte aussi la raison du refus

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et nous sommes le 13/11/2026 à 10h00
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon compte Google est connecté

  Scénario: Un échange planifié ouvre son entrée, poussée dans Google
    Quand je planifie une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Alors les événements publiés comprennent :
      | événement            | compte    | membre   | moment             |
      | CalendarEntryCreated | SOLEAN IT | personne | 13/11/2026 à 10h00 |
      | ExchangePushed       | SOLEAN IT | personne | 13/11/2026 à 10h00 |

  Scénario: Une poussée refusée, puis relancée par moi
    Soit Google refuse les événements que je pousse
    Et je planifie une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Quand Google accepte de nouveau mes événements et que je relance sa synchronisation
    Alors les événements publiés comprennent :
      | événement            | compte    | membre   | raison                 | moment             |
      | CalendarEntryCreated | SOLEAN IT | personne |                        | 13/11/2026 à 10h00 |
      | PushRefused          | SOLEAN IT | personne | calendarRefusedThePush | 13/11/2026 à 10h00 |
      | ExchangePushed       | SOLEAN IT | moi      |                        | 13/11/2026 à 10h00 |

  Scénario: Un échange déplacé garde son entrée
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Quand je la déplace au 18/11/2026 à 9h00
    Alors l'événement « CalendarEntryCreated » n'est publié qu'une fois

  Scénario: Un échange déplacé dont Google refuse la poussée garde son entrée
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et Google refuse les événements que je pousse
    Quand je la déplace au 18/11/2026 à 9h00
    Alors l'événement « CalendarEntryCreated » n'est publié qu'une fois

  Scénario: Une poussée qui n'atteint rien attend la reconnexion
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et Google refuse désormais mon jeton
    Quand je la déplace au 18/11/2026 à 9h00
    Alors les événements publiés comprennent :
      | événement     | compte    | membre   | moment             |
      | PushPostponed | SOLEAN IT | personne | 13/11/2026 à 10h00 |

  Scénario: Sans connexion, l'entrée d'un échange supprimé est oubliée
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et je déconnecte mon compte Google
    Quand je supprime cet échange
    Alors les événements publiés comprennent :
      | événement              | compte    | membre   | moment             |
      | CalendarEntryForgotten | SOLEAN IT | personne | 13/11/2026 à 10h00 |

  Scénario: Un échange supprimé quitte Google, et son entrée est oubliée
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Quand je supprime cet échange
    Alors les événements publiés comprennent :
      | événement              | compte    | membre   | moment             |
      | CalendarEntryForgotten | SOLEAN IT | personne | 13/11/2026 à 10h00 |
