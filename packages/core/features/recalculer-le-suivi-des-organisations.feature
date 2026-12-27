# language: fr
@RebuildFollowUps
Fonctionnalité: Recalculer le suivi des organisations
  En tant qu'opérateur de la plateforme
  Je veux recalculer le suivi de chaque organisation prospectée
  Afin que les organisations prospectées avant le suivi, ou dont le suivi a pris du retard, le retrouvent à jour

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00

  Scénario: Le suivi de chaque organisation se recalcule
    Soit les réactions aux gestes n'ont pas encore suivi
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand le suivi des organisations est recalculé
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           |
      | Safran | Appel du 15/11/2026 09:00 |

  Scénario: Le recalcul retrouve les opportunités gagnées
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et les réactions aux gestes n'ont pas encore suivi
    Et j'ai gagné "Audit SI 2027"
    Quand le suivi des organisations est recalculé
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | statut  |
      | Safran | Cliente |

  Scénario: Le recalcul retrouve les opportunités gagnées, pas celles encore ouvertes
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Quand le suivi des organisations est recalculé
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | statut           |
      | Safran | Jamais contactée |
