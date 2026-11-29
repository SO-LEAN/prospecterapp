# language: fr
@OfferChannels @ForgetAppointmentOfErasedExchange
Fonctionnalité: La mise en place d'une page de réservation et l'oubli d'un rendez-vous enregistrent leur événement
  En tant que mainteneur
  Je veux que la mise en place de ma page de réservation et l'oubli d'un rendez-vous enregistrent leur événement, même quand aucun contexte ne le lit encore
  Afin qu'un autre contexte puisse réagir à une création comme à une suppression
  L'événement porte le moment de la commande, et l'hôte qui a agi, ou personne pour une réaction du système

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon compte Google est connecté
    Et nous sommes le 23/11/2026 à 10h00

  Scénario: Ma première action sur ma page de réservation la met en place
    Quand je propose les canaux "Appel"
    Alors les événements publiés comprennent :
      | événement        | compte    | membre | moment             |
      | BookingPageSetUp | SOLEAN IT | moi    | 23/11/2026 à 10h00 |

  Scénario: Le rendez-vous d'un échange que je supprime est oublié
    Soit je règle mes plages :
      | jour  | de    | à     |
      | mardi | 09:00 | 09:30 |
    Et ma prise de rendez-vous est active
    Et quelqu'un vient de réserver par mon lien public le 24/11/2026 à 9h00
    Quand je supprime l'échange de cette réservation
    Alors les événements publiés comprennent :
      | événement            | compte    | membre   | moment             |
      | AppointmentForgotten | SOLEAN IT | personne | 23/11/2026 à 10h00 |
