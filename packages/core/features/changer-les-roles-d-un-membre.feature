# language: fr
@ChangeAMembersRoles
Fonctionnalité: Changer les rôles d'un membre
  En tant qu'administrateur d'un compte
  Je veux changer les rôles d'un membre de mon équipe
  Afin qu'il travaille avec seulement les droits dont il a besoin

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles

  Scénario: Un administrateur donne le droit aux données personnelles à un membre
    Soit je suis connecté en tant que "Michel"
    Quand je donne à "Alan" les rôles "prospecteur, données personnelles"
    Alors "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA"
    Et "Alan" a le droit aux données personnelles
    Et les événements publiés comprennent :
      | événement          | compte    | membre | moment             |
      | MemberRolesChanged | SOLEAN IT | Michel | 15/10/2026 à 09h00 |

  Scénario: Un membre garde au moins un rôle de travail
    Soit je suis connecté en tant que "Michel"
    Quand je donne à "Alan" les rôles ""
    Alors c'est refusé : "A member needs at least one role: prospector, personal data or administrator"
    Et "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"

  Scénario: Seul un administrateur change les rôles d'un membre
    Soit "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Ada"
    Quand je donne à "Alan" les rôles "prospecteur, données personnelles"
    Alors c'est refusé : "Only the account's administrators can change a member's roles"
    Et "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"

  Scénario: Les membres d'un autre compte sont inconnus
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et je suis connecté en tant que "Grace"
    Quand je donne à "Alan" les rôles "prospecteur, données personnelles"
    Alors le refus dit que le membre "Alan" est inconnu
    Et "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"

  Scénario: Le compte garde un administrateur
    Soit je suis connecté en tant que "Michel"
    Quand je donne à "Michel" les rôles "prospecteur, données personnelles"
    Alors c'est refusé : "The account needs an administrator"
    Et le refus porte sur le champ "roles", pour la raison "lastAdministrator"
    Et "Michel" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN"

  Scénario: Un administrateur cède son rôle quand un autre administrateur reste
    Soit "Grace" est administrateur de "SOLEAN IT"
    Et je suis connecté en tant que "Michel"
    Quand je donne à "Michel" les rôles "prospecteur"
    Alors "Michel" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"

  Scénario: Le seul administrateur change ses autres rôles
    Soit je suis connecté en tant que "Michel"
    Quand je donne à "Michel" les rôles "administrateur"
    Alors "Michel" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_ADMIN"
