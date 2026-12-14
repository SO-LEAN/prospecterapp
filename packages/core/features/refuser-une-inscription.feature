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
    Et le super administrateur ne voit aucune inscription à valider
    Et parmi les inscriptions refusées, il voit :
      | raison sociale | forme juridique | statut  | tentatives | il peut                |
      | Atelier Martin |                 | refused | 1          | s'inscrire de nouveau |

  Scénario: Refuser une inscription dont l'e-mail n'est pas confirmé est refusé
    Soit l'inscription non confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"
