# language: fr
@MoveOpportunity
Fonctionnalité: Faire changer une opportunité d'étape
  En tant que prospecteur
  Je veux dire où en est chacune de mes affaires
  Afin de voir mon pipeline tel qu'il est

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30

  Scénario: Avancer d'une étape
    Quand je fais passer "Audit SI 2027" à l'étape "Qualification"
    Alors "Audit SI 2027" est ouverte, à l'étape "Qualification"
    Et les événements publiés comprennent :
      | événement         | compte    | membre | moment             |
      | OpportunityMoved  | SOLEAN IT | moi    | 14/12/2026 à 16h30 |
    Et son changement d'étape de "Découverte" à "Qualification" est publié

  Scénario: Sauter des étapes, puis reculer
    Quand je fais passer "Audit SI 2027" à l'étape "Proposition"
    Et je la fais passer à l'étape "Qualification"
    Alors "Audit SI 2027" est ouverte, à l'étape "Qualification"

  Scénario: Repasser à la même étape ne publie rien
    Quand je fais passer "Audit SI 2027" à l'étape "Découverte"
    Alors "Audit SI 2027" est ouverte, à l'étape "Découverte"
    Et aucun événement « OpportunityMoved » n'est publié

  Scénario: Une étape inconnue est refusée
    Quand je fais passer "Audit SI 2027" à l'étape "Signature"
    Alors c'est refusé : "An opportunity moves to a stage of the pipeline"
    Et le refus nomme l'étape "Signature", pour la raison "unknownStage"
    Et "Audit SI 2027" est ouverte, à l'étape "Découverte"

  Plan du Scénario: Clore n'est pas changer d'étape
    Quand je fais passer "Audit SI 2027" à l'étape "<clôture>"
    Alors c'est refusé : "An opportunity is won or lost by closing it, not by moving it"
    Et le refus nomme l'étape "<clôture>", pour la raison "closingIsNotAMove"
    Et "Audit SI 2027" est ouverte, à l'étape "Découverte"

    Exemples:
      | clôture |
      | Gagnée  |
      | Perdue  |

  Scénario: Une opportunité d'un autre compte est introuvable
    Soit l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" fait passer "Audit SI 2027" à l'étape "Qualification"
    Alors c'est introuvable, pour la raison "unknownOpportunity"
    Et "Audit SI 2027" est ouverte, à l'étape "Découverte"
