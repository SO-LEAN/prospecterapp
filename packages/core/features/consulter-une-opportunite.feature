# language: fr
@ConsultOpportunity
Fonctionnalité: Consulter une opportunité
  En tant que prospecteur
  Je veux lire une de mes affaires en entier
  Afin de savoir où elle en est et ce qu'elle vaut

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA", un TJM de 650 €, un démarrage le "04/01/2027" et une durée de 60 jours
    Et nous sommes le 14/12/2026 à 16h30
    Et j'ai fait passer "Audit SI 2027" à l'étape "Qualification"

  Scénario: Consulter une opportunité ouverte
    Quand je consulte l'opportunité "Audit SI 2027"
    Alors je lis l'opportunité :
      | nom            | Audit SI 2027 |
      | organisation   | Safran SA     |
      | étape          | Qualification |
      | TJM            | 650 €         |
      | démarrage      | 04/01/2027    |
      | durée          | 60 jours      |
      | montant estimé | 39000 €       |
      | issue          | ouverte       |
    Et sa fiche montre la frise :
      | étape         | depuis             |
      | Découverte    | 10/12/2026 à 10h00 |
      | Qualification | 14/12/2026 à 16h30 |
    Et elle permet "MoveOpportunity, WinOpportunity, LoseOpportunity, ReviseOpportunity, EraseOpportunity"

  Scénario: Consulter une opportunité perdue
    Soit nous sommes le 18/12/2026 à 11h00
    Et je perds "Audit SI 2027" pour la raison "Prix", avec le commentaire "100 € de trop"
    Quand je consulte l'opportunité "Audit SI 2027"
    Alors je lis l'opportunité :
      | étape       | Qualification      |
      | issue       | perdue             |
      | raison      | Prix               |
      | commentaire | 100 € de trop      |
      | close le    | 18/12/2026 à 11h00 |
    Et elle permet "ReviseOpportunity, EraseOpportunity"

  Scénario: Elle montre le nom que l'organisation porte aujourd'hui
    Soit je révise l'identité de "Safran SA" :
      | raison sociale | Safran Group |
    Quand je consulte l'opportunité "Audit SI 2027"
    Alors je lis l'opportunité :
      | organisation | Safran Group |

  Scénario: Elle montre le nom que le client final porte aujourd'hui
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Et je révise l'identité de "Safran SA" :
      | raison sociale | Safran Group |
    Quand je consulte l'opportunité "Mission PLM"
    Alors je lis l'opportunité :
      | organisation | Alten        |
      | client final | Safran Group |

  Scénario: Elle garde le nom d'une organisation qu'on ne prospecte plus
    Soit j'arrête de prospecter "Safran SA"
    Quand je consulte l'opportunité "Audit SI 2027"
    Alors je lis l'opportunité :
      | organisation | Safran SA          |
      | issue        | perdue             |
      | raison       | Projet abandonné   |

  Scénario: Elle montre le client final et l'échange d'où elle vient
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Alten"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et j'ouvre l'opportunité "Mission PLM" depuis l'échange avec "Nicolas Bonnet"
    Et je donne à l'opportunité "Mission PLM" le client final "Safran SA"
    Quand je consulte l'opportunité "Mission PLM"
    Alors je lis l'opportunité :
      | organisation  | Alten          |
      | client final  | Safran SA      |
      | interlocuteur | Nicolas Bonnet |
    Et elle vient de l'échange avec "Nicolas Bonnet"

  Scénario: Une opportunité d'un autre compte est introuvable
    Soit l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" consulte l'opportunité "Audit SI 2027"
    Alors c'est introuvable, pour la raison "unknownOpportunity"
