# language: fr
@ConsultOpportunityHistory
Fonctionnalité: L'historique des opportunités
  En tant que prospecteur
  Je veux retrouver les opportunités closes
  Afin de relire comment elles se sont passées

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Kiabi SAS"
    Et nous sommes le 01/10/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA", un TJM de 650 €, un démarrage le "04/01/2027" et une durée de 60 jours
    Et j'ai ouvert l'opportunité "Refonte e-commerce" avec "Kiabi SAS" et le contact "Nicolas Bonnet"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 10/10/2026 à 10h00
    Et j'ai gagné "Audit SI 2027"
    Et nous sommes le 03/11/2026 à 10h00
    Et j'ai perdu "Refonte e-commerce" pour la raison "Prix"
    Et nous sommes le 13/12/2026 à 10h00

  Scénario: Les opportunités closes, les plus récentes d'abord
    Quand je consulte l'historique des opportunités
    Alors l'historique montre :
      | nom                | organisation | interlocuteur  | TJM   | issue   | raison | close le           |
      | Refonte e-commerce | Kiabi SAS    | Nicolas Bonnet |       | perdue  | Prix   | 03/11/2026 à 10h00 |
      | Audit SI 2027      | Safran SA    |                | 650 € | gagnée  |        | 10/10/2026 à 10h00 |

  Scénario: Filtrer les perdues
    Quand je consulte l'historique des opportunités perdues
    Alors je vois dans l'historique "Refonte e-commerce"

  Scénario: Filtrer les gagnées
    Quand je consulte l'historique des opportunités gagnées
    Alors je vois dans l'historique "Audit SI 2027"

  Scénario: Filtrer sur une période
    Quand je consulte l'historique des opportunités closes du 01/10/2026 au 31/10/2026
    Alors je vois dans l'historique "Audit SI 2027"

  Scénario: Une période commence après les clôtures d'avant
    Quand je consulte l'historique des opportunités closes du 11/10/2026 au 31/12/2026
    Alors je vois dans l'historique "Refonte e-commerce"

  Scénario: Le premier et le dernier jour de la période comptent en entier
    Quand je consulte l'historique des opportunités closes du 10/10/2026 au 03/11/2026
    Alors je vois dans l'historique "Refonte e-commerce, Audit SI 2027"

  Scénario: Une opportunité close à minuit appartient au jour qui commence
    Soit nous sommes le 01/11/2026 à 0h00
    Et j'ai gagné "TMA 2027"
    Et nous sommes le 13/12/2026 à 10h00
    Quand je consulte l'historique des opportunités closes du 01/11/2026 au 30/11/2026
    Alors je vois dans l'historique "Refonte e-commerce, TMA 2027"

  Scénario: Une opportunité close à minuit n'appartient pas au jour qui finit
    Soit nous sommes le 01/11/2026 à 0h00
    Et j'ai gagné "TMA 2027"
    Et nous sommes le 13/12/2026 à 10h00
    Quand je consulte l'historique des opportunités closes du 01/10/2026 au 31/10/2026
    Alors je vois dans l'historique "Audit SI 2027"

  Scénario: La frise d'une opportunité close
    Quand je consulte l'historique des opportunités
    Alors dans l'historique, la frise de "Audit SI 2027" montre :
      | étape      | depuis             |
      | Découverte | 01/10/2026 à 9h00  |
      | Gagnée     | 10/10/2026 à 10h00 |

  Scénario: Elle donne l'échange d'où elle vient
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et j'ouvre l'opportunité "Mission PLM" depuis l'échange avec "Nicolas Bonnet"
    Et j'ai perdu "Mission PLM" pour la raison "Calendrier"
    Quand je consulte l'historique des opportunités
    Alors dans l'historique, "Mission PLM" vient de l'échange avec "Nicolas Bonnet"

  Scénario: Une organisation dont on a arrêté la prospection
    Soit j'arrête de prospecter "Kiabi SAS"
    Quand je consulte l'historique des opportunités
    Alors je vois dans l'historique "Refonte e-commerce, Audit SI 2027"

  Scénario: L'historique se lit par tranches
    Soit 25 opportunités avec "Safran SA" perdues pour la raison "Prix"
    Quand je consulte l'historique des opportunités
    Alors l'historique en montre 20 et donne un lien vers la suite

  Scénario: La suite de l'historique
    Soit 25 opportunités avec "Safran SA" perdues pour la raison "Prix"
    Quand je consulte la suite de l'historique
    Alors je vois dans l'historique "Opportunité 5, Opportunité 4, Opportunité 3, Opportunité 2, Opportunité 1, Refonte e-commerce, Audit SI 2027"
    Et l'historique n'a pas de suite

  Scénario: Les opportunités closes au même instant se suivent d'une tranche à l'autre
    Soit 21 opportunités avec "Safran SA" perdues au même instant pour la raison "Prix"
    Quand je consulte la suite de l'historique
    Alors je vois dans l'historique "Opportunité 1, Refonte e-commerce, Audit SI 2027"

  Scénario: Les opportunités d'un autre compte n'y sont pas
    Soit l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" consulte l'historique des opportunités
    Alors l'historique est vide
