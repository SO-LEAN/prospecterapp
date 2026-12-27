# language: fr
@RefuseASignUp
Fonctionnalité: Refuser une inscription
  En tant que super administrateur de Prospecter
  Je veux refuser une inscription dont l'e-mail est confirmé
  Afin qu'aucun compte ne s'ouvre pour elle, sans la supprimer

  Scénario: Refuser une inscription n'ouvre aucun compte, et la garde à part, parmi les refusées
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors aucun compte n'est ouvert
    Et l'inscription de "Atelier Martin" a publié « SignUpRefused », sans membre
    Et le super administrateur ne voit aucune inscription à valider
    Et parmi les inscriptions refusées, il voit :
      | raison sociale | forme juridique | statut  | tentatives | il peut                |
      | Atelier Martin |                 | refused | 1          | s'inscrire de nouveau |

  Scénario: Refuser une inscription dont l'e-mail n'est pas confirmé est refusé
    Soit l'inscription non confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Refuser une inscription déjà acceptée est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur accepte l'inscription de "Atelier Martin"
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Refuser une inscription déjà refusée est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur refuse l'inscription de "Atelier Martin"
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"
    Et l'événement « SignUpRefused » n'est publié qu'une fois

  Scénario: Refuser une inscription inconnue est refusé
    Quand le super administrateur refuse l'inscription "019b0000-0000-7000-8000-000000000567"
    Alors c'est refusé : "Sign-up 019b0000-0000-7000-8000-000000000567 not found"
