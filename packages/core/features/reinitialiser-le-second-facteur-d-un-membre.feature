# language: fr
@ResetAMembersSecondFactor
Fonctionnalité: Réinitialiser le second facteur d'un membre
  En tant qu'administrateur d'un compte
  Je veux réinitialiser le second facteur d'un membre qui l'a perdu
  Afin qu'il se connecte de nouveau et en active un nouveau

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" a activé un second facteur

  Scénario: Un second facteur perdu
    Soit je suis connecté en tant que "Michel"
    Et nous sommes le "2026-10-20 14:00"
    Quand je réinitialise le second facteur de "Alan"
    Alors "Alan" active un nouveau second facteur à sa prochaine connexion
    Et les événements publiés comprennent :
      | événement         | compte    | membre | moment             |
      | SecondFactorReset | SOLEAN IT | Michel | 20/10/2026 à 14h00 |

  Scénario: Seul un administrateur réinitialise un second facteur
    Soit "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Ada"
    Quand je réinitialise le second facteur de "Alan"
    Alors c'est refusé : "Only the account's administrators can reset a member's second factor"
    Et le refus est réservé aux administrateurs
    Et le second facteur de "Alan" reste le même

  Scénario: Un autre administrateur réinitialise le second facteur d'un administrateur
    Soit "Grace" est administrateur de "SOLEAN IT"
    Et "Grace" a activé un second facteur
    Et je suis connecté en tant que "Michel"
    Quand je réinitialise le second facteur de "Grace"
    Alors "Grace" active un nouveau second facteur à sa prochaine connexion

  Scénario: Un administrateur ne réinitialise pas son propre second facteur
    Soit "Michel" a activé un second facteur
    Et je suis connecté en tant que "Michel"
    Quand je réinitialise le second facteur de "Michel"
    Alors c'est refusé : "An administrator cannot reset their own second factor"
    Et le refus porte sur le champ "", pour la raison "ownSecondFactorReset"
    Et le second facteur de "Michel" reste le même

  Scénario: Les membres d'un autre compte sont inconnus
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et je suis connecté en tant que "Grace"
    Quand je réinitialise le second facteur de "Alan"
    Alors le refus dit que le membre "Alan" est inconnu
    Et le second facteur de "Alan" reste le même

  Scénario: Un membre retiré est inconnu
    Soit je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand je réinitialise le second facteur de "Alan"
    Alors le refus dit que le membre "Alan" est inconnu

  Scénario: Un membre sans second facteur n'a rien à réinitialiser
    Soit "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Michel"
    Quand je réinitialise le second facteur de "Ada"
    Alors le refus dit que "Ada" n'a pas de second facteur à réinitialiser
    Et le second facteur de "Ada" reste le même
