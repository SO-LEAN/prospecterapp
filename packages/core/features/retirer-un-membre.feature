# language: fr
@RemoveAMember
Fonctionnalité: Retirer un membre du compte
  En tant qu'administrateur d'un compte
  Je veux retirer un membre de mon équipe
  Afin de couper l'accès d'une personne qui quitte mon organisation, ou invitée par erreur

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles

  Scénario: Un administrateur retire un membre, qui quitte l'équipe
    Soit je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Et je consulte mon équipe
    Alors mon équipe est :
      | membre | rôles                                                     |
      | Michel | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN |
    Et les événements publiés comprennent :
      | événement     | compte    | membre | moment             |
      | MemberRemoved | SOLEAN IT | Michel | 15/10/2026 à 09h00 |

  Scénario: Seul un administrateur retire un membre
    Soit "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Ada"
    Quand je retire "Alan" du compte
    Alors c'est refusé : "Only the account's administrators can remove a member"
    Et "Alan" est dans l'équipe de "SOLEAN IT"

  Scénario: Les membres d'un autre compte sont inconnus
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et je suis connecté en tant que "Grace"
    Quand je retire "Alan" du compte
    Alors le refus dit que le membre "Alan" est inconnu
    Et "Alan" est dans l'équipe de "SOLEAN IT"

  Scénario: Un administrateur ne se retire pas lui-même, il est le propriétaire du compte
    Soit je suis connecté en tant que "Michel"
    Quand je retire "Michel" du compte
    Alors c'est refusé : "An administrator cannot remove themselves from the account"
    Et le refus porte sur le champ "", pour la raison "ownRemoval"
    Et "Michel" est dans l'équipe de "SOLEAN IT"

  Scénario: Un membre déjà retiré est inconnu
    Soit je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand je retire "Alan" du compte
    Alors le refus dit que le membre "Alan" est inconnu

  Scénario: On ne change plus les rôles d'un membre retiré
    Soit je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand je donne à "Alan" les rôles "prospecteur, données personnelles"
    Alors le refus dit que le membre "Alan" est inconnu

  Scénario: Un membre retiré ne consulte plus son compte, qui lui dit que son accès a été retiré
    Soit je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Et je suis connecté en tant que "Alan"
    Quand je consulte mon compte
    Alors le refus dit que le membre "Alan" est retiré du compte

  Scénario: Un membre retiré reste connu des autres contextes, pour l'historique
    Soit je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand un autre contexte demande à Accounts qui sont les membres :
      | Alan |
    Alors Accounts répond que "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
