# language: fr
@SignUpAgain
Fonctionnalité: Se réinscrire après un refus
  En tant qu'organisation dont l'inscription a été refusée
  Je veux m'inscrire de nouveau, avec le même e-mail
  Afin que le super administrateur revoie ma demande

  Scénario: Se réinscrire après un refus remet l'inscription parmi celles à valider, avec ses tentatives
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur refuse l'inscription de "Atelier Martin"
    Quand la personne qui a inscrit "Atelier Martin" s'inscrit de nouveau :
      | raison sociale  | Atelier Martin & fils |
      | forme juridique | SARL                  |
    Et elle confirme de nouveau son inscription
    Alors l'inscription de "Atelier Martin" a publié « OrganizationSignedUpAgain », sans membre
    Et le super administrateur liste les inscriptions à valider
    Et il voit les inscriptions :
      | raison sociale        | forme juridique | statut             | tentatives | il peut                                         |
      | Atelier Martin & fils | SARL            | awaitingValidation | 2          | accepter, rattacher à un compte, refuser, geler |

  Scénario: Se réinscrire après un refus attend de nouveau la confirmation de l'e-mail
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur refuse l'inscription de "Atelier Martin"
    Quand la personne qui a inscrit "Atelier Martin" s'inscrit de nouveau :
      | raison sociale | Atelier Martin |
    Alors mon inscription attend la confirmation de mon e-mail :
      | raison sociale | Atelier Martin |
    Et le super administrateur ne voit aucune inscription à valider

  Scénario: Se réinscrire sans raison sociale est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur refuse l'inscription de "Atelier Martin"
    Quand la personne qui a inscrit "Atelier Martin" s'inscrit de nouveau :
      | forme juridique | SARL |
    Alors c'est refusé : "A sign-up needs its organization's corporate name"

  Scénario: Se réinscrire sans avoir été refusé est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Quand la personne qui a inscrit "Atelier Martin" s'inscrit de nouveau :
      | raison sociale | Atelier Martin |
    Alors c'est refusé : "The sign-up does not offer this in its status"
