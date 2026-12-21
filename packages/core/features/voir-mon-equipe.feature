# language: fr
@ViewMyTeam
Fonctionnalité: Voir mon équipe
  En tant que membre d'un compte
  Je veux voir les membres de mon compte et leurs rôles
  Afin de savoir avec qui je prospecte

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est membre de "SOLEAN IT" qui l'administre
    Et "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles

  Scénario: Les membres du compte
    Soit je suis connecté en tant que "Ada"
    Quand je consulte mon équipe
    Alors mon équipe est :
      | membre | rôles                                                     |
      | Michel | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN |
      | Ada    | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA            |
      | Alan   | ROLE_USER, ROLE_PROSPECTOR                                |

  Scénario: Un administrateur inscrit un membre à son équipe
    Soit je suis connecté en tant que "Michel"
    Quand je consulte mon équipe
    Alors je peux sur mon équipe :
      | inscrire un membre |

  Scénario: Seul un administrateur inscrit un membre, change les rôles d'un membre, réinitialise son second facteur et le retire
    Soit "Michel" a activé un second facteur
    Et je suis connecté en tant que "Alan"
    Quand je consulte mon équipe
    Alors je ne peux rien sur mon équipe
    Et je ne peux rien sur les membres de mon équipe

  Scénario: Un administrateur change les rôles de chaque membre, les siens compris, retire chaque autre membre et réinitialise le second facteur des autres membres qui l'ont activé
    Soit "Michel" a activé un second facteur
    Et "Ada" a activé un second facteur
    Et je suis connecté en tant que "Michel"
    Quand je consulte mon équipe
    Alors je peux sur les membres de mon équipe :
      | membre | gestes                                                         |
      | Michel | changer ses rôles                                               |
      | Ada    | changer ses rôles, le retirer, réinitialiser son second facteur |
      | Alan   | changer ses rôles, le retirer                                   |

  Scénario: Les membres d'un autre compte ne sont pas de mon équipe
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est membre de "ACME" qui l'administre
    Et je suis connecté en tant que "Alan"
    Quand je consulte mon équipe
    Alors mon équipe est :
      | membre | rôles                                                     |
      | Michel | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN |
      | Ada    | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA            |
      | Alan   | ROLE_USER, ROLE_PROSPECTOR                                |
