# language: fr
@ViewPipeline
Fonctionnalité: Consulter mon pipeline
  En tant que prospecteur
  Je veux voir mes affaires en cours, rangées par étape
  Afin de savoir où chacune en est et ce que vaut chaque étape

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00

  Scénario: Les opportunités ouvertes, rangées par étape
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA", un TJM de 650 €, un démarrage le "04/01/2027" et une durée de 60 jours
    Et j'ai fait passer "Audit SI 2027" à l'étape "Proposition"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA", un TJM de 500 €, un démarrage le "01/02/2027" et une durée de 100 jours
    Et j'ai ouvert l'opportunité "Refonte e-commerce" avec "Safran SA"
    Quand je consulte mon pipeline
    Alors il montre les étapes :
      | étape             | nombre | montant estimé | opportunités                 |
      | Découverte        | 2      | 50000 €        | Refonte e-commerce, TMA 2027 |
      | Qualification     | 0      | 0 €            |                              |
      | Proposition       | 1      | 39000 €        | Audit SI 2027                |
      | Entretiens client | 0      | 0 €            |                              |
      | Négociation       | 0      | 0 €            |                              |

  Scénario: Ce que montre une opportunité
    Soit le contact "Nicolas Bonnet" de "Safran SA"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Nicolas Bonnet"
    Et je corrige l'opportunité "Audit SI 2027" avec un TJM de 650 €, un démarrage le "04/01/2027" et une durée de 60 jours
    Et nous sommes le 14/12/2026 à 9h00
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" montre :
      | nom           | organisation | interlocuteur  | TJM   | jours dans l'étape |
      | Audit SI 2027 | Safran SA    | Nicolas Bonnet | 650 € | 4                  |

  Scénario: Ce que permet une opportunité du pipeline
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand je consulte mon pipeline
    Alors dans mon pipeline, "Audit SI 2027" permet "MoveOpportunity, WinOpportunity, LoseOpportunity, ReviseOpportunity, EraseOpportunity, LinkExchange, UnlinkExchange"

  Scénario: Les jours dans l'étape se comptent sur l'horloge du lecteur
    Soit je lis l'heure de "UTC"
    Et nous sommes le 11/12/2026 à 0h30
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 11/12/2026 à 23h30
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" montre :
      | nom           | jours dans l'étape |
      | Audit SI 2027 | 1                  |

  Scénario: Dans une étape, la dernière entrée d'abord
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 11/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 12/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Refonte e-commerce" avec "Safran SA"
    Et nous sommes le 13/12/2026 à 10h00
    Et j'ai fait passer "Audit SI 2027" à l'étape "Qualification"
    Et j'ai fait passer "Audit SI 2027" à l'étape "Découverte"
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" montre :
      | nom                | jours dans l'étape |
      | Audit SI 2027      | 0                  |
      | Refonte e-commerce | 1                  |
      | TMA 2027           | 2                  |

  Scénario: Une étape trop pleine est paginée
    Soit 25 opportunités avec "Safran SA" à l'étape "Découverte"
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" en montre 20, en compte 25 et donne un lien vers la suite

  Scénario: Une étape paginée compte et somme toutes ses opportunités
    Soit 25 opportunités avec "Safran SA" à l'étape "Découverte", d'un TJM de 1000 € sur un jour
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" en compte 25, pour un montant estimé de 25000 €

  Scénario: La suite d'une étape
    Soit 25 opportunités avec "Safran SA" à l'étape "Découverte"
    Quand je consulte la suite de l'étape "Découverte"
    Alors l'étape "Découverte" montre :
      | nom            |
      | Opportunité 5  |
      | Opportunité 4  |
      | Opportunité 3  |
      | Opportunité 2  |
      | Opportunité 1  |
    Et l'étape "Découverte" n'a pas de suite

  Scénario: Ni les closes, ni les organisations sans opportunité
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Refonte e-commerce" avec "Safran SA"
    Et j'ai perdu "Refonte e-commerce" pour la raison "Prix"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" montre :
      | nom           | organisation |
      | Audit SI 2027 | Safran SA    |

  Scénario: Les opportunités d'un autre compte n'y sont pas
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" consulte son pipeline
    Alors il montre les étapes :
      | étape             | nombre | montant estimé | opportunités |
      | Découverte        | 0      | 0 €            |              |
      | Qualification     | 0      | 0 €            |              |
      | Proposition       | 0      | 0 €            |              |
      | Entretiens client | 0      | 0 €            |              |
      | Négociation       | 0      | 0 €            |              |

  Scénario: Une opportunité qui dort le dit
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 20/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 31/12/2026 à 10h00
    Quand je consulte mon pipeline
    Alors l'étape "Découverte" montre :
      | nom           | dort depuis |
      | TMA 2027      |             |
      | Audit SI 2027 | 21          |
