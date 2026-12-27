# language: fr
@RequestMyEmailChange
Fonctionnalité: Demander à changer mon e-mail
  En tant que membre
  Je veux changer l'e-mail avec lequel je me connecte, après avoir prouvé que la nouvelle adresse est à moi
  Afin de n'avoir qu'un seul e-mail, celui avec lequel je me connecte et que mes collègues voient

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Claire" est administrateur de "SOLEAN IT"
    Et "Claire" se connecte avec "claire@exemple.test"

  Scénario: Le membre change son e-mail
    Soit je suis connecté en tant que "Claire"
    Quand je demande à changer mon e-mail pour "claire.martin@exemple.test"
    Alors un code de vérification est envoyé à "claire.martin@exemple.test"
    Et "Claire" se connecte toujours avec "claire@exemple.test"

  Scénario: L'adresse est celle d'un collègue
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.test"
    Et je suis connecté en tant que "Claire"
    Quand je demande à changer mon e-mail pour "alan@exemple.test"
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"
    Et aucun code de vérification n'est envoyé

  Scénario: L'adresse est celle d'un membre d'un autre compte
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et "Grace" se connecte avec "grace@exemple.test"
    Et je suis connecté en tant que "Claire"
    Quand je demande à changer mon e-mail pour "grace@exemple.test"
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"
    Et aucun code de vérification n'est envoyé

  Scénario: L'adresse est celle d'un membre retiré du compte
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.test"
    Et je suis connecté en tant que "Claire"
    Et j'ai retiré "Alan" du compte
    Quand je demande à changer mon e-mail pour "alan@exemple.test"
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"
    Et aucun code de vérification n'est envoyé

  Scénario: L'adresse est celle avec laquelle le membre se connecte déjà
    Soit je suis connecté en tant que "Claire"
    Quand je demande à changer mon e-mail pour "claire@exemple.test"
    Alors c'est refusé : "I already sign in with this email"
    Et le refus porte sur le champ "email", pour la raison "sameLoginEmail"
    Et aucun code de vérification n'est envoyé
