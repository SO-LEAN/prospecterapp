# language: fr
@CompareWithDirectory
Fonctionnalité: Mettre à jour une organisation depuis l'annuaire
  En tant que prospecteur
  Je veux reprendre de l'annuaire les champs que je choisis
  Afin que l'organisation soit à jour sans rien perdre de ce que j'ai saisi

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'annuaire des entreprises connaît les établissements :
      | SIRET          | dénomination | nature juridique | rue                    | code postal | ville      | état   |
      | 56208213000013 | SAFRAN       | 5599             | 2 BOULEVARD DU GENERAL | 75015       | PARIS      | ouvert |
      | 56208213000021 | SAFRAN       | 5599             | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG | fermé  |
      | 21750001600019 | VILLE DE PARIS | 7210           | 4 RUE DE LOBAU         | 75004       | PARIS      | ouvert |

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

  Scénario: Un établissement que l'annuaire ne connaît pas
    Soit l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 55210055400013 |
    Quand je compare "Safran" à l'annuaire
    Alors c'est refusé : l'annuaire ne connaît pas ce SIRET

  Scénario: Sans annuaire, pas de comparaison
    Soit l'annuaire des entreprises ne répond pas
    Et l'organisation "Safran" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
    Quand je compare "Safran" à l'annuaire
    Alors c'est refusé, faute de réponse de l'annuaire
