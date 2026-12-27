# language: fr
@FindEstablishments @StartProspecting
Fonctionnalité: Commencer à prospecter une organisation depuis l'annuaire des entreprises
  En tant que prospecteur
  Je veux choisir dans l'annuaire l'établissement que je commence à prospecter
  Afin que sa raison sociale, son adresse et son SIRET se remplissent sans que je les tape

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'annuaire des entreprises connaît les établissements :
      | SIRET          | dénomination | rue                    | code postal | ville      | pays | activité | commune | état   |
      | 56208213000013 | SAFRAN       | 2 BOULEVARD DU GENERAL | 75015       | PARIS      | FR   | 70.10Z   | 75115   | ouvert |
      | 56208213000021 | SAFRAN       | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG | FR   | 70.10Z   | 67482   | fermé  |
      | 55210055400039 | GLOBEX       | 3 RUE SERVIENT         | 69003       | LYON       | FR   | 47.64Z   | 69383   | ouvert |
      | 79976916100016 | GOOGLE       | GORDON HOUSE           |             | DUBLIN     | IE   | 73.11Z   |         | ouvert |

  Scénario: Les établissements du nom cherché, avec leur adresse et leur SIRET
    Quand je cherche "Safran" dans l'annuaire
    Alors l'annuaire me propose :
      | SIRET          | dénomination | rue                    | code postal | ville      | pays | activité | fermé |
      | 56208213000013 | SAFRAN       | 2 BOULEVARD DU GENERAL | 75015       | PARIS      | FR   | 70.10Z   | non   |
      | 56208213000021 | SAFRAN       | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG | FR   | 70.10Z   | oui   |

  Scénario: L'adresse de l'établissement sur une ligne, sans son pays
    Quand je cherche "Globex" dans l'annuaire
    Alors l'annuaire me propose :
      | SIRET          | adresse                   | pays |
      | 55210055400039 | 3 RUE SERVIENT 69003 LYON | FR   |

  Scénario: Un établissement à l'étranger garde le pays que l'annuaire lui donne
    Quand je cherche "Google" dans l'annuaire
    Alors l'annuaire me propose :
      | SIRET          | ville  | pays |
      | 79976916100016 | DUBLIN | IE   |

  Scénario: Sans annuaire, je crée l'organisation à la main
    Soit l'annuaire des entreprises ne répond pas
    Quand je cherche "Safran" dans l'annuaire
    Alors l'annuaire ne me propose rien, faute de réponse
    Quand je commence à prospecter l'organisation :
      | raison sociale | Safran                 |
      | rue            | 2 BOULEVARD DU GENERAL |
      | code postal    | 75015                  |
      | ville          | PARIS                  |
    Alors l'organisation "Safran" est enregistrée avec :
      | rue         | 2 BOULEVARD DU GENERAL |
      | code postal | 75015                  |
      | ville       | PARIS                  |

  Scénario: Le SIRET de l'établissement choisi est enregistré
    Quand je commence à prospecter l'organisation :
      | raison sociale | Safran SA         |
      | SIRET          | 562 082 130 00013 |
    Alors l'organisation "Safran SA" est enregistrée avec :
      | SIRET | 56208213000013 |

  Scénario: Un SIRET invalide est refusé
    Quand je commence à prospecter l'organisation :
      | raison sociale | Safran SA |
      | SIRET          | 123       |
    Alors c'est refusé : "SIRET "123" is not valid"
    Et l'organisation "SOLEAN IT" compte 0 organisation active

  Scénario: Le SIRET d'une autre organisation de ma base est refusé, en la nommant
    Soit l'organisation "Safran Paris" fait partie de mes organisations avec :
      | SIRET | 56208213000013 |
    Quand je commence à prospecter l'organisation :
      | raison sociale | Safran SA      |
      | SIRET          | 56208213000013 |
    Alors c'est refusé : "Safran Paris already has this SIRET"
    Et l'organisation "SOLEAN IT" compte 1 organisation active

  Scénario: Le SIRET peut être celui d'une organisation prospectée par un autre compte
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Safran Paris" appartient à "Concurrent" avec :
      | SIRET | 56208213000013 |
    Quand je commence à prospecter l'organisation :
      | raison sociale | Safran SA      |
      | SIRET          | 56208213000013 |
    Alors l'organisation "Safran SA" est enregistrée avec :
      | SIRET | 56208213000013 |
