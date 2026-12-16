# language: fr
@FreezeASignUp @AcceptASignUp @RefuseASignUp
Fonctionnalité: Geler une inscription
  En tant que super administrateur de Prospecter
  Je veux geler une inscription dont l'e-mail est confirmé
  Afin de décider plus tard de l'accepter ou de la refuser

  Scénario: Geler une inscription n'ouvre aucun compte, et la garde parmi celles à valider
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur gèle l'inscription de "Atelier Martin"
    Alors aucun compte n'est ouvert
    Et l'inscription de "Atelier Martin" a publié « SignUpFrozen », sans membre
    Et le super administrateur liste les inscriptions à valider
    Et il voit les inscriptions :
      | raison sociale | forme juridique | statut | tentatives | il peut                                  |
      | Atelier Martin |                 | frozen | 1          | accepter, rattacher à un compte, refuser |

  Scénario: Geler une inscription, puis l'accepter, ouvre son compte
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur gèle l'inscription de "Atelier Martin"
    Quand le super administrateur accepte l'inscription de "Atelier Martin"
    Et je me connecte en personne qui a inscrit "Atelier Martin"
    Et je consulte mon compte
    Alors je vois mon compte :
      | raison sociale de mon organisation | Atelier Martin                                             |
      | mes rôles                          | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA, ROLE_ADMIN |

  Scénario: Geler une inscription, puis la refuser, la met parmi les refusées
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur gèle l'inscription de "Atelier Martin"
    Quand le super administrateur refuse l'inscription de "Atelier Martin"
    Alors le super administrateur ne voit aucune inscription à valider
    Et parmi les inscriptions refusées, il voit :
      | raison sociale | forme juridique | statut  | tentatives | il peut               |
      | Atelier Martin |                 | refused | 1          | s'inscrire de nouveau |

  Scénario: Geler une inscription déjà gelée est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur gèle l'inscription de "Atelier Martin"
    Quand le super administrateur gèle l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Geler une inscription dont l'e-mail n'est pas confirmé est refusé
    Soit l'inscription non confirmée de :
      | raison sociale | Atelier Martin |
    Quand le super administrateur gèle l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Geler une inscription refusée est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur refuse l'inscription de "Atelier Martin"
    Quand le super administrateur gèle l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Geler une inscription acceptée est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Atelier Martin |
    Et le super administrateur accepte l'inscription de "Atelier Martin"
    Quand le super administrateur gèle l'inscription de "Atelier Martin"
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Geler une inscription inconnue est refusé
    Quand le super administrateur gèle l'inscription "019b0000-0000-7000-8000-000000000567"
    Alors c'est refusé : "Sign-up 019b0000-0000-7000-8000-000000000567 not found"
