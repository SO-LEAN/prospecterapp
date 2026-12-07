# language: fr
@RemoveMyOrganizationLogo @DiscardRemovedAccountLogo
Fonctionnalité: Retirer le logo de mon organisation
  En tant qu'administrateur d'un compte
  Je veux retirer le logo de mon organisation quand il n'est plus le bon
  Afin que l'application et ma page de rendez-vous n'affichent pas une image erronée

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter

  Scénario: Le logo est retiré du compte et du stockage
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et je suis connecté en tant qu'administrateur de "SOLEAN IT"
    Quand je retire le logo de mon organisation
    Alors le compte "SOLEAN IT" n'a plus de logo
    Et le stockage ne contient plus "solean.png"

  Scénario: Le fichier reste tant que le retrait n'est pas enregistré
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et je suis connecté en tant qu'administrateur de "SOLEAN IT"
    Et le prochain enregistrement est refusé : "Written meanwhile"
    Quand je retire le logo de mon organisation
    Alors c'est refusé : "Written meanwhile"
    Et le stockage contient "solean.png"

  Scénario: Sans logo, il n'y a rien à retirer
    Soit je suis connecté en tant qu'administrateur de "SOLEAN IT"
    Quand je retire le logo de mon organisation
    Alors c'est refusé : "There is no logo to remove"

  Scénario: Un membre qui ne peut pas changer le logo ne peut pas le retirer
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je retire le logo de mon organisation
    Alors c'est refusé : "Only the account's administrators can remove its logo"
    Et le stockage contient "solean.png"

  Scénario: Un membre qui ne peut pas changer le logo n'apprend pas si le compte en a un
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je retire le logo de mon organisation
    Alors c'est refusé : "Only the account's administrators can remove its logo"
