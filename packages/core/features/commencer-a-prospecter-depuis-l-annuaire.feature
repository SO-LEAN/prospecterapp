# language: fr
@FindEstablishments
Fonctionnalité: Commencer à prospecter une organisation depuis l'annuaire des entreprises
  En tant que prospecteur
  Je veux choisir dans l'annuaire l'établissement que je commence à prospecter
  Afin que sa raison sociale, son adresse et son SIRET se remplissent sans que je les tape

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'annuaire des entreprises connaît les établissements :
      | SIRET          | dénomination | rue                    | code postal | ville      | activité | commune | état   |
      | 56208213000013 | SAFRAN       | 2 BOULEVARD DU GENERAL | 75015       | PARIS      | 70.10Z   | 75115   | ouvert |
      | 56208213000021 | SAFRAN       | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG | 70.10Z   | 67482   | fermé  |
      | 55210055400039 | GLOBEX       | 3 RUE SERVIENT         | 69003       | LYON       | 47.64Z   | 69383   | ouvert |

  Scénario: Les établissements du nom cherché, avec leur adresse et leur SIRET
    Quand je cherche "Safran" dans l'annuaire
    Alors l'annuaire me propose :
      | SIRET          | dénomination | rue                    | code postal | ville      | activité | fermé |
      | 56208213000013 | SAFRAN       | 2 BOULEVARD DU GENERAL | 75015       | PARIS      | 70.10Z   | non   |
      | 56208213000021 | SAFRAN       | 18 RUE DES ENTREPRISES | 67000       | STRASBOURG | 70.10Z   | oui   |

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
