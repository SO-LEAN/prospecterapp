# language: fr
@TrackFollowUp
Fonctionnalité: Suivre une organisation
  En tant que prospecteur
  Je veux que le suivi de chaque organisation suive ses échanges et ses actions à faire
  Afin de voir dans la liste où j'en suis avec elle

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00

  Scénario: Un échange annulé n'est plus le prochain
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Quand j'annule cette visio
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | prochain échange |
      | Safran |                  |

  Scénario: Un échange déplacé est le prochain à son nouveau moment
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Quand je déplace cette visio au 30/11/2026 à 9h00
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | prochain échange          |
      | Safran | Visio du 30/11/2026 09:00 |

  Scénario: Un échange planifié marqué fait devient le dernier
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Quand je marque cette visio faite
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           | prochain échange |
      | Safran | Visio du 17/11/2026 14:00 |                  |

  Scénario: Un échange supprimé n'est plus le dernier
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio faite
    Quand je supprime cet échange
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange |
      | Safran |                 |

  Scénario: Une action cochée n'est plus ouverte
    Soit j'ai noté à faire pour "Nicolas Bonnet" "Envoyer mon CV" pour le 20/11/2026
    Quand je la coche
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | actions ouvertes | prochaine action |
      | Safran | 0                |                  |

  Scénario: Une action supprimée n'est plus ouverte
    Soit j'ai noté à faire pour "Nicolas Bonnet" "Envoyer mon CV" pour le 20/11/2026
    Quand je la supprime
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | actions ouvertes |
      | Safran | 0                |

  Scénario: Le suivi de chaque organisation se recalcule
    Soit les réactions aux gestes n'ont pas encore suivi
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand le suivi des organisations est recalculé
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           |
      | Safran | Appel du 15/11/2026 09:00 |

  Scénario: L'échange qui vient de changer compte même quand l'historique de l'organisation est en retard
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et l'historique des organisations est en retard sur leurs échanges
    Et nous sommes le 17/11/2026 à 15h00
    Quand je marque cette visio faite
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           | prochain échange |
      | Safran | Visio du 17/11/2026 14:00 |                  |

  Scénario: L'échange qui vient d'être supprimé ne compte plus même quand l'historique de l'organisation est en retard
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio faite
    Et l'historique des organisations est en retard sur leurs échanges
    Quand je supprime cet échange
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange |
      | Safran |                 |
