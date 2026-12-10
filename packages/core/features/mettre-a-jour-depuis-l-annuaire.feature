# language: fr
@CompareWithDirectory @ReviseFromDirectory
Fonctionnalité: Mettre à jour une organisation depuis l'annuaire
  En tant que prospecteur
  Je veux reprendre de l'annuaire les champs que je choisis
  Afin que l'organisation soit à jour sans rien perdre de ce que j'ai saisi

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'annuaire des entreprises connaît les établissements :
      | SIRET          | dénomination   | nature juridique | rue                    | code postal | ville             | état   |
      | 56208213000013 | SAFRAN         | 5599             | 2 BOULEVARD DU GENERAL | 75015       | PARIS             | ouvert |
      | 56208213000021 | SAFRAN         | 5599             | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG        | fermé  |
      | 21750001600019 | VILLE DE PARIS | 7210             | 4 RUE DE LOBAU         | 75004       | PARIS             | ouvert |
      | 30613890001294 | DECATHLON      | 5800             | 4 BOULEVARD DE MONS    | 59650       | VILLENEUVE-D'ASCQ | ouvert |

  Scénario: Comparer une organisation à son établissement
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET       | 56208213000013 |
      | rue         | 10 rue de Lyon |
      | code postal | 75012          |
      | ville       | Paris          |
    Quand je compare "Safran" à l'annuaire
    Alors l'annuaire propose :
      | champ           | dans Prospecter            | dans l'annuaire                    | différence      |
      | raison sociale  | Safran                     | SAFRAN                             | à la casse près |
      | forme juridique |                            | SA                                 | à ajouter       |
      | SIRET           | 56208213000013             | 56208213000013                     | aucune          |
      | adresse         | 10 rue de Lyon 75012 Paris | 2 BOULEVARD DU GENERAL 75015 PARIS | à remplacer     |

  Scénario: Ce que l'annuaire ne donne pas n'est pas proposé
    Soit l'organisation "Ville de Paris" fait partie de mes organisations avec :
      | forme juridique | collectivité   |
      | SIRET           | 21750001600019 |
    Quand je compare "Ville de Paris" à l'annuaire
    Alors l'annuaire propose :
      | champ          | dans Prospecter | dans l'annuaire              | différence      |
      | raison sociale | Ville de Paris  | VILLE DE PARIS               | à la casse près |
      | SIRET          | 21750001600019  | 21750001600019               | aucune          |
      | adresse        |                 | 4 RUE DE LOBAU 75004 PARIS   | à ajouter       |

  Scénario: Une société européenne a sa forme juridique
    Soit l'organisation "Decathlon" fait partie de mes organisations
    Quand je compare "Decathlon" à l'établissement "30613890001294" de l'annuaire
    Alors l'annuaire propose d'ajouter la forme juridique "SE"

  Scénario: Comparer une organisation sans SIRET à l'établissement choisi
    Soit l'organisation "Safran" fait partie de mes organisations
    Quand je compare "Safran" à l'établissement "56208213000013" de l'annuaire
    Alors l'annuaire propose d'ajouter le SIRET "56208213000013"

  Scénario: L'établissement choisi passe avant celui du SIRET enregistré
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
    Quand je compare "Safran" à l'établissement "56208213000021" de l'annuaire
    Alors l'annuaire propose de remplacer le SIRET "56208213000013" par "56208213000021"

  Scénario: Un établissement fermé est signalé
    Soit l'organisation "Safran" fait partie de mes organisations
    Quand je compare "Safran" à l'établissement "56208213000021" de l'annuaire
    Alors l'annuaire signale que l'établissement est fermé

  Scénario: Sans SIRET ni établissement choisi, rien à comparer
    Soit l'organisation "Safran" fait partie de mes organisations
    Quand je compare "Safran" à l'annuaire
    Alors c'est refusé : "Safran has no SIRET to compare with the directory"
    Et le refus porte sur le SIRET de "Safran"

  Scénario: Un établissement que l'annuaire ne connaît pas
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 55210055400013 |
    Quand je compare "Safran" à l'annuaire
    Alors c'est refusé : l'annuaire ne connaît pas le SIRET "55210055400013"

  Scénario: Sans annuaire, pas de comparaison
    Soit l'annuaire des entreprises ne répond pas
    Et l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
    Quand je compare "Safran" à l'annuaire
    Alors c'est refusé, faute de réponse de l'annuaire

  Scénario: Seuls les champs choisis sont repris
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
      | rue   | 10 rue de Lyon |
    Quand je reprends de l'annuaire, pour "Safran" :
      | forme juridique | SA                     |
      | rue             | 2 BOULEVARD DU GENERAL |
      | code postal     | 75015                  |
      | ville           | PARIS                  |
    Alors l'organisation "Safran" est enregistrée avec :
      | raison sociale  | Safran                 |
      | forme juridique | SA                     |
      | SIRET           | 56208213000013         |
      | rue             | 2 BOULEVARD DU GENERAL |
      | code postal     | 75015                  |
      | ville           | PARIS                  |
    Et "Safran" a déménagé

  Scénario: Le SIRET d'une autre organisation de ma base est refusé
    Soit l'organisation "Safran Paris" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
    Et l'organisation "Safran" fait partie de mes organisations
    Quand je reprends de l'annuaire, pour "Safran" :
      | SIRET | 56208213000013 |
    Alors c'est refusé : "Safran Paris already has this SIRET"

  Scénario: Une adresse reprise est géocodée comme après un déménagement
    Soit le géocodeur trouve "BOULEVARD DU GENERAL" à Paris 15e (75115)
    Et l'organisation "Safran" fait partie de mes organisations
    Quand je reprends de l'annuaire, pour "Safran" :
      | rue         | 2 BOULEVARD DU GENERAL |
      | code postal | 75015                  |
      | ville       | PARIS                  |
      | pays        | FR                     |
    Alors la commune publiée de "Safran" est "75115", en "FR"

  Scénario: Une raison sociale reprise garde le reste de l'identité et ne déménage pas l'organisation
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | forme juridique | SA             |
      | type            | client         |
      | rue             | 10 rue de Lyon |
    Quand je reprends de l'annuaire, pour "Safran" :
      | raison sociale | SAFRAN |
    Alors l'organisation "Safran" est enregistrée avec :
      | raison sociale  | SAFRAN         |
      | forme juridique | SA             |
      | type            | client         |
      | rue             | 10 rue de Lyon |
    Et les événements de "Safran" sont LegalIdentityRevised

  Scénario: Une adresse reprise ne révise pas l'identité
    Soit l'organisation "Safran" fait partie de mes organisations
    Quand je reprends de l'annuaire, pour "Safran" :
      | ville | PARIS |
    Alors les événements de "Safran" sont Relocated

  Scénario: Une adresse reprise dans la ville d'une organisation semblable éveille le soupçon
    Soit l'organisation "Safran SA" fait partie de mes organisations avec :
      | ville | PARIS |
    Et l'organisation "Safran" fait partie de mes organisations
    Quand je reprends de l'annuaire, pour "Safran" :
      | ville | PARIS |
    Alors "Safran" est signalée comme doublon possible de "Safran SA"

  Scénario: Sans champ choisi, rien ne change
    Soit l'organisation "Safran" fait partie de mes organisations
    Quand je ne reprends rien de l'annuaire, pour "Safran"
    Alors aucun fait d'organisation n'est publié
    Quand j'écris les observations de "Safran" : "Rappeler lundi"
    Alors le fait publié de "Safran" est présente, non géolocalisée, révision 2
