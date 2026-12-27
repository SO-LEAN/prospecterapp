# language: fr
@AttachASignUp @RegisterTheAttachedMember
Fonctionnalité: Rattacher une inscription à un compte existant
  En tant que super administrateur de Prospecter
  Je veux rattacher une inscription au compte d'une organisation qui utilise déjà Prospecter, avec les rôles de la personne
  Afin qu'une personne qui rejoint une organisation déjà cliente n'ouvre pas un second compte

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter

  Scénario: Rattacher une inscription fait de la personne inscrite un membre du compte, avec les rôles choisis
    Soit l'inscription confirmée de :
      | raison sociale | Solean |
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles | prospecteur |
    Et je me connecte en personne qui a inscrit "Solean"
    Et je consulte mon compte
    Alors je vois mon compte :
      | raison sociale de mon organisation | SOLEAN IT                  |
      | mes rôles                          | ROLE_USER, ROLE_PROSPECTOR |
    Et l'inscription de "Solean" a publié « SignUpAttached », sans membre
    Et le super administrateur ne voit aucune inscription à valider

  Scénario: La personne rattachée trouve son profil avec l'e-mail avec lequel elle se connecte
    Soit l'inscription confirmée de :
      | raison sociale      | Solean            |
      | e-mail de connexion | camille@solean.fr |
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles | prospecteur |
    Et je me connecte en personne qui a inscrit "Solean"
    Et je consulte mon compte
    Alors je vois mon compte :
      | prénom | |
      | nom    | |
      | e-mail | camille@solean.fr |

  Scénario: Rattacher une inscription à un compte inconnu est refusé
    Soit l'inscription confirmée de :
      | raison sociale | Solean |
    Quand le super administrateur rattache l'inscription de "Solean" au compte "019b0000-0000-7000-8000-000000000606" :
      | rôles | prospecteur |
    Alors c'est refusé : "Account 019b0000-0000-7000-8000-000000000606 not found"

  Scénario: Rattacher une inscription sans rôle est refusé, et l'inscription attend toujours sa validation
    Soit l'inscription confirmée de :
      | raison sociale | Solean |
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles |  |
    Alors c'est refusé : "A member needs at least one role: prospector, personal data or administrator"
    Et le super administrateur liste les inscriptions à valider
    Et il voit les inscriptions :
      | raison sociale | forme juridique | statut             | tentatives | il peut                                         |
      | Solean         |                 | awaitingValidation | 1          | accepter, rattacher à un compte, refuser, geler |

  Scénario: Rattacher une inscription gelée fait aussi de la personne inscrite un membre du compte
    Soit l'inscription confirmée de :
      | raison sociale | Solean |
    Et le super administrateur gèle l'inscription de "Solean"
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles | données personnelles, administrateur |
    Et je me connecte en personne qui a inscrit "Solean"
    Et je consulte mon compte
    Alors je vois mon compte :
      | raison sociale de mon organisation | SOLEAN IT                                 |
      | mes rôles                          | ROLE_USER, ROLE_PERSONAL_DATA, ROLE_ADMIN |

  Scénario: Rattacher une inscription dont l'e-mail n'est pas confirmé est refusé
    Soit l'inscription non confirmée de :
      | raison sociale | Solean |
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles | prospecteur |
    Alors c'est refusé : "The sign-up does not offer this in its status"

  Scénario: Rattacher une inscription déjà acceptée est refusé, sans inscrire un second membre
    Soit l'inscription confirmée de :
      | raison sociale | Solean |
    Et le super administrateur accepte l'inscription de "Solean"
    Quand le super administrateur rattache l'inscription de "Solean" au compte de "SOLEAN IT" :
      | rôles | prospecteur |
    Alors c'est refusé : "The sign-up does not offer this in its status"
    Et l'événement « MemberRegistered » n'est publié qu'une fois
