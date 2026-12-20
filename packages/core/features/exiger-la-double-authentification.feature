# language: fr
@RequireTwoFactor @StopRequiringTwoFactor
Fonctionnalité: Exiger la double authentification
  En tant qu'administrateur d'un compte
  Je veux exiger la double authentification de tous ses membres
  Afin qu'un mot de passe seul ne suffise plus pour entrer dans le compte

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant qu'administrateur de "SOLEAN IT"

  Scénario: L'administrateur l'exige
    Soit nous sommes le "2026-10-20 14:00"
    Quand j'exige la double authentification pour le compte
    Alors mon compte est enregistré avec :
      | double authentification exigée | oui              |
      | mon organisation modifiée le   | 2026-10-20 14:00 |
    Et les événements publiés comprennent :
      | événement         | compte    | membre | moment             |
      | TwoFactorRequired | SOLEAN IT | moi    | 20/10/2026 à 14h00 |
    Quand je consulte mon compte
    Alors je vois mon compte :
      | double authentification exigée | oui |

  Scénario: L'administrateur ne l'exige plus
    Soit j'exige la double authentification pour le compte
    Et nous sommes le "2026-10-21 09:30"
    Quand je n'exige plus la double authentification pour le compte
    Alors mon compte est enregistré avec :
      | double authentification exigée | non              |
      | mon organisation modifiée le   | 2026-10-21 09:30 |
    Et les événements publiés comprennent :
      | événement                 | compte    | membre | moment             |
      | TwoFactorNoLongerRequired | SOLEAN IT | moi    | 21/10/2026 à 09h30 |

  Scénario: Seul un administrateur l'exige
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand j'exige la double authentification pour le compte
    Alors c'est refusé : "Only the account's administrators can require two-factor authentication"
    Et le refus est réservé aux administrateurs
    Et mon compte est enregistré avec :
      | double authentification exigée | non |

  Scénario: Seul un administrateur cesse de l'exiger
    Soit j'exige la double authentification pour le compte
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je n'exige plus la double authentification pour le compte
    Alors c'est refusé : "Only the account's administrators can stop requiring two-factor authentication"
    Et le refus est réservé aux administrateurs
    Et mon compte est enregistré avec :
      | double authentification exigée | oui |
