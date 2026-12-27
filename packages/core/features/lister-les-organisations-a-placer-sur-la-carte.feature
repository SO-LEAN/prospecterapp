# language: fr
@ListOrganizationsToLocate
Fonctionnalité: Lister les organisations à placer sur la carte
  En tant que prospecteur
  Je veux parcourir les organisations que je prospecte et que la carte ne place pas
  Afin de compléter leurs adresses

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le géocodeur situe "Strasbourg" en 7.75, 48.58

  Scénario: Je ne vois que mes organisations sans position, les plus récentes d'abord
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "ACME" fait partie de mes organisations avec :
      | ville | Nulle-part |
    Et l'organisation "Globex" fait partie de mes organisations avec :
      | ville | Strasbourg |
    Et l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Umbrella" appartient à "Concurrent"
    Quand je liste mes organisations à placer sur la carte
    Alors la liste affiche :
      | nom     | ville      |
      | Initech |            |
      | ACME    | Nulle-part |
    Et il n'y a pas de suite

  Scénario: Une organisation que la carte place sort de la liste
    Soit l'organisation "ACME" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Quand je déménage "ACME" à l'adresse :
      | ville | Strasbourg |
    Et je liste mes organisations à placer sur la carte
    Alors la liste affiche :
      | nom    |
      | Globex |

  Scénario: Une tranche d'organisations à placer en compte 20
    Soit 21 organisations font partie de mes organisations
    Quand je liste mes organisations à placer sur la carte
    Alors je trouve 20 organisations
    Et il y a une suite

  Scénario: Les organisations à placer arrivent par tranches, chacune après la précédente
    Soit 3 organisations font partie de mes organisations
    Quand je liste mes organisations à placer sur la carte, 2 à la fois
    Alors la liste affiche :
      | nom             |
      | Organisation 03 |
      | Organisation 02 |
    Et il y a une suite
    Quand je demande la suite des organisations à placer sur la carte
    Alors la liste affiche :
      | nom             |
      | Organisation 01 |
    Et il n'y a pas de suite
