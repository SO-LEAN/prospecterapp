# language: fr
Fonctionnalité: Publier les faits de Sales
  En tant que contexte de Prospecter
  Je veux connaître l'état de chaque opportunité qui change, sans lire les tables de Sales
  Afin de compter ce que les opportunités d'un compte m'apprennent

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00

  Scénario: Une opportunité ouverte publie un fait présent, à sa première étape
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA"
    Alors le fait publié de "Audit SI 2027" est présent, révision 1, avec les étapes :
      | étape      | depuis             |
      | Découverte | 10/12/2026 à 10h00 |

  Scénario: Le fait publié nomme l'organisation avec qui l'opportunité se traite
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA"
    Alors le fait publié de "Audit SI 2027" se traite avec "Safran SA"

  Scénario: Le fait publié nomme l'interlocuteur de l'opportunité
    Soit le contact "Nicolas Bonnet" de "Safran SA"
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Nicolas Bonnet"
    Alors le fait publié de "Audit SI 2027" a pour interlocuteur "Nicolas Bonnet"

  Scénario: Une opportunité qui change d'étape publie chaque étape et sa révision suivante
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30
    Quand je fais passer "Audit SI 2027" à l'étape "Proposition"
    Alors le fait publié de "Audit SI 2027" est présent, révision 2, avec les étapes :
      | étape       | depuis             |
      | Découverte  | 10/12/2026 à 10h00 |
      | Proposition | 14/12/2026 à 16h30 |

  Scénario: Une opportunité gagnée publie son issue et quand elle a été close
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 18/12/2026 à 11h00
    Quand je gagne "Audit SI 2027"
    Alors le fait publié de "Audit SI 2027" la dit gagnée le "18/12/2026 à 11h00"

  Scénario: Une opportunité perdue publie sa raison
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 18/12/2026 à 11h00
    Quand je perds "Audit SI 2027" pour la raison "Prix", avec le commentaire "100 € de trop"
    Alors le fait publié de "Audit SI 2027" la dit perdue pour la raison "Prix" le "18/12/2026 à 11h00"

  Scénario: Une opportunité effacée donne un fait terminal
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand j'efface l'opportunité "Audit SI 2027"
    Alors le fait publié de "Audit SI 2027" est absent, révision 0

  Scénario: Le fait terminal nomme encore l'organisation avec qui l'opportunité se traite
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand j'efface l'opportunité "Audit SI 2027"
    Alors le fait publié de "Audit SI 2027" se traite avec "Safran SA"
