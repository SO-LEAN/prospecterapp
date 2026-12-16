# language: fr
@CountTheSignUpsAwaitingValidation
Fonctionnalité: Compter les inscriptions en attente
  En tant que super administrateur de Prospecter
  Je veux savoir combien d'inscriptions attendent ma décision
  Afin de les traiter sans ouvrir mon écran

  Scénario: Compter les inscriptions confirmées, sans celle dont l'e-mail n'est pas confirmé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et l'inscription confirmée de :
      | raison sociale | Boulangerie Dupont |
    Et l'inscription confirmée de :
      | raison sociale | Garage Petit |
    Et l'inscription non confirmée de :
      | raison sociale | Menuiserie Leroy |
    Quand le super administrateur compte les inscriptions en attente
    Alors il en compte 3

  Plan du scénario: Une inscription <décidée> ne compte plus
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et l'inscription confirmée de :
      | raison sociale | Boulangerie Dupont |
    Et l'inscription confirmée de :
      | raison sociale | Garage Petit |
    Et le super administrateur <décision> l'inscription de "Atelier Martin"
    Quand le super administrateur compte les inscriptions en attente
    Alors il en compte 2

    Exemples:
      | décidée  | décision |
      | acceptée | accepte  |
      | refusée  | refuse   |
      | gelée    | gèle     |

  Scénario: Rien en attente, rien à compter
    Soit l'inscription non confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur compte les inscriptions en attente
    Alors il en compte 0
