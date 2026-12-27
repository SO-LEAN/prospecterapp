# language: fr
@ListTheSignUps @ViewASignUp
Fonctionnalité: Lister les inscriptions
  En tant que super administrateur de Prospecter
  Je veux voir les inscriptions qui attendent ma décision
  Afin d'accepter, de refuser ou de geler chacune

  Scénario: Lister les inscriptions à valider, les plus anciennes d'abord, sans celles dont l'e-mail n'est pas confirmé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et l'inscription non confirmée de :
      | raison sociale | Garage Petit |
    Et l'inscription confirmée de :
      | raison sociale  | Boulangerie Dupont |
      | forme juridique | SARL               |
    Quand le super administrateur liste les inscriptions à valider
    Alors il voit les inscriptions :
      | raison sociale     | forme juridique | statut             | tentatives | il peut                                         |
      | Atelier Martin     |                 | awaitingValidation | 1          | accepter, rattacher à un compte, refuser, geler |
      | Boulangerie Dupont | SARL            | awaitingValidation | 1          | accepter, rattacher à un compte, refuser, geler |

  Scénario: Lister les inscriptions à valider par tranches
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et l'inscription confirmée de :
      | raison sociale | Boulangerie Dupont |
    Et l'inscription confirmée de :
      | raison sociale | Garage Petit |
    Quand le super administrateur liste les inscriptions à valider, 2 à la fois
    Alors il voit les inscriptions "Atelier Martin, Boulangerie Dupont", puis d'autres
    Quand il liste les suivantes
    Alors il voit les inscriptions "Garage Petit", et aucune autre

  Scénario: Lister les inscriptions à valider, sans celle qui est acceptée
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et l'inscription confirmée de :
      | raison sociale | Boulangerie Dupont |
    Et le super administrateur accepte l'inscription de "Atelier Martin"
    Quand le super administrateur liste les inscriptions à valider
    Alors il voit les inscriptions "Boulangerie Dupont", et aucune autre

  Scénario: Voir une inscription acceptée, qui n'offre plus rien
    Soit l'inscription confirmée de :
      | raison sociale  | Atelier Martin |
      | forme juridique | SARL           |
    Et le super administrateur accepte l'inscription de "Atelier Martin"
    Quand le super administrateur voit l'inscription de "Atelier Martin"
    Alors il voit les inscriptions :
      | raison sociale | forme juridique | statut   | tentatives | il peut |
      | Atelier Martin | SARL            | accepted | 1          |         |

  Scénario: Voir une inscription inconnue est refusé
    Quand le super administrateur voit l'inscription "019b0000-0000-7000-8000-000000000567"
    Alors c'est refusé : "Sign-up 019b0000-0000-7000-8000-000000000567 not found"
