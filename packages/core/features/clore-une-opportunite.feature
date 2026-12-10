# language: fr
@WinOpportunity @LoseOpportunity
Fonctionnalité: Clore une opportunité gagnée ou perdue
  En tant que prospecteur
  Je veux dire comment chacune de mes affaires s'est terminée
  Afin de savoir ce que je gagne, et pourquoi je perds

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30
    Et j'ai fait passer "Audit SI 2027" à l'étape "Négociation"
    Et nous sommes le 18/12/2026 à 11h00

  Scénario: La gagner
    Quand je gagne "Audit SI 2027"
    Alors "Audit SI 2027" est gagnée, depuis l'étape "Négociation"
    Et les événements publiés comprennent :
      | événement      | compte    | membre | moment             |
      | OpportunityWon | SOLEAN IT | moi    | 18/12/2026 à 11h00 |
    Et son gain depuis l'étape "Négociation" est publié

  Scénario: La perdre, avec sa raison
    Quand je perds "Audit SI 2027" pour la raison "Prix", avec le commentaire "100 € de trop"
    Alors "Audit SI 2027" est perdue pour la raison "Prix", avec le commentaire "100 € de trop"
    Et sa perte pour la raison "Prix" est publiée

  Scénario: Une perte sans raison est refusée
    Quand je perds "Audit SI 2027" sans dire pourquoi
    Alors c'est refusé : "A lost opportunity says why it was lost"
    Et le refus porte sur le champ "reason", pour la raison "lossWithoutReason"
    Et "Audit SI 2027" est ouverte, à l'étape "Négociation"

  Scénario: Une raison inconnue est refusée
    Quand je perds "Audit SI 2027" pour la raison "Météo", avec le commentaire ""
    Alors c'est refusé : "A lost opportunity says why it was lost"
    Et le refus porte sur le champ "reason", pour la raison "lossWithoutReason"

  Scénario: Une opportunité close ne se rouvre pas
    Soit j'ai perdu "Audit SI 2027" pour la raison "Calendrier"
    Quand je gagne "Audit SI 2027"
    Alors c'est refusé : "A closed opportunity is neither moved, won nor lost again"
    Et le refus dit que "Audit SI 2027" est close
    Et "Audit SI 2027" est perdue pour la raison "Calendrier", sans commentaire

  Scénario: Une opportunité close ne se perd pas à nouveau
    Soit j'ai gagné "Audit SI 2027"
    Quand je perds "Audit SI 2027" pour la raison "Autre", avec le commentaire ""
    Alors c'est refusé : "A closed opportunity is neither moved, won nor lost again"
    Et le refus dit que "Audit SI 2027" est close

  Scénario: Une opportunité close ne change plus d'étape
    Soit j'ai perdu "Audit SI 2027" pour la raison "Autre candidat choisi"
    Quand je fais passer "Audit SI 2027" à l'étape "Proposition"
    Alors c'est refusé : "A closed opportunity is neither moved, won nor lost again"
    Et le refus dit que "Audit SI 2027" est close

  Scénario: Close, elle garde ses étapes
    Quand je gagne "Audit SI 2027"
    Alors la frise de "Audit SI 2027" montre :
      | étape       | depuis             |
      | Découverte  | 10/12/2026 à 10h00 |
      | Négociation | 14/12/2026 à 16h30 |
      | Gagnée      | 18/12/2026 à 11h00 |
