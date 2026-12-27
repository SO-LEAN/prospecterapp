# language: fr
@AcceptASignUp @OpenTheSignedUpAccount
Fonctionnalité: Accepter une inscription
  En tant que super administrateur de Prospecter
  Je veux accepter une inscription dont l'e-mail est confirmé
  Afin que l'organisation utilise Prospecter, administrée par la personne qui l'a inscrite

  Scénario: Accepter une inscription ouvre le compte de l'organisation, administré par la personne inscrite
    Soit l'inscription confirmée de :
      | raison sociale  | Atelier Martin |
      | forme juridique | SARL           |
    Quand le super administrateur accepte l'inscription de "Atelier Martin"
    Et je me connecte en personne qui a inscrit "Atelier Martin"
    Et je consulte mon compte
    Alors je vois mon compte :
      | raison sociale de mon organisation  | Atelier Martin                                             |
      | forme juridique de mon organisation | SARL                                                       |
      | mes rôles                           | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN |

  Scénario: Accepter une inscription dont l'e-mail n'est pas confirmé est refusé
    Soit l'inscription non confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur accepte l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"
    Et aucun compte n'est ouvert

  Scénario: Accepter une inscription déjà acceptée est refusé, sans ouvrir un second compte
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur accepte l'inscription de "Atelier Martin"
    Quand le super administrateur accepte l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"
    Et l'événement « AccountOpened » n'est publié qu'une fois

  Scénario: Accepter une inscription inconnue est refusé
    Quand le super administrateur accepte l'inscription "019b0000-0000-7000-8000-000000000567"
    Alors c'est refusé : "Sign-up 019b0000-0000-7000-8000-000000000567 not found"
