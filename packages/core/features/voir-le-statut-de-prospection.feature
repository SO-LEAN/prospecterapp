# language: fr
@SearchProspectedOrganizations @TrackFollowUp @TrackWonOpportunity
Fonctionnalité: Le statut de prospection d'une organisation se déduit de ses échanges
  En tant que prospecteur
  Je veux voir où j'en suis avec chaque organisation
  Sans avoir à le saisir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00

  Scénario: Sans échange, elle n'a jamais été contactée
    Soit le suivi des organisations est recalculé
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut           |
      | Safran | Jamais contactée |

  Plan du scénario: Un échange sans réponse la rend contactée
    Soit <échange>
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut    |
      | Safran | Contactée |

    Exemples:
      | échange                                                                     |
      | j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 |
      | j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 qui n'a pas abouti |
      | j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45          |

  Plan du scénario: Un échange tenu la met en conversation
    Soit <échange>
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut          |
      | Safran | En conversation |

    Exemples:
      | échange                                                         |
      | j'ai noté un e-mail reçu de "Nicolas Bonnet" le 15/11/2026 à 9h00 |
      | j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 |
      | j'ai noté un rendez-vous envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 |

  Scénario: Une visio planifiée qui a eu lieu la met en conversation
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 16/11/2026 à 11h00
    Et nous sommes le 16/11/2026 à 12h00
    Et j'ai marqué cette visio faite
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut          |
      | Safran | En conversation |

  Scénario: Une visio annulée la rend contactée
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Et j'ai annulé cette visio
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut    |
      | Safran | Contactée |

  Scénario: Le statut ne recule pas avec le temps
    Soit j'ai noté un e-mail reçu de "Nicolas Bonnet" le 16/05/2026 à 9h00
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut          |
      | Safran | En conversation |

  Scénario: Il recule quand ses échanges tenus sont effacés
    Soit j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 16/11/2026 à 11h00
    Et nous sommes le 16/11/2026 à 12h00
    Et j'ai marqué cette visio faite
    Quand je supprime cet échange
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | statut    |
      | Safran | Contactée |

  Scénario: L'organisation prend le statut le plus avancé de ses contacts
    Soit le contact "Julie Martin" de "Safran"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 14/11/2026 à 9h00
    Et j'ai noté un e-mail envoyé à "Julie Martin" le 15/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut          |
      | Safran | En conversation |

  Scénario: Un échange avec l'organisation elle-même compte
    Soit j'ai noté un appel envoyé à "Safran" elle-même le 15/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut          |
      | Safran | En conversation |

  Scénario: Une opportunité gagnée la rend cliente
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut  |
      | Safran | Cliente |

  Scénario: Elle reste cliente après un nouvel échange
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | statut  |
      | Safran | Cliente |

  Scénario: Elle ne l'est plus quand son opportunité gagnée est effacée
    Soit j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Quand j'efface l'opportunité "Audit SI 2027"
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | statut    |
      | Safran | Contactée |

  Scénario: Le gain d'une opportunité effacée, livré après son effacement, ne la rend pas cliente
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Et j'efface l'opportunité "Audit SI 2027"
    Quand le gain de "Audit SI 2027" est publié de nouveau
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | statut           |
      | Safran | Jamais contactée |

  Scénario: Filtrer sur un statut
    Soit l'organisation "Kiabi" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je liste mes organisations « Jamais contactée »
    Alors la liste affiche :
      | nom   | statut           |
      | Kiabi | Jamais contactée |

  Scénario: Filtrer sur plusieurs statuts
    Soit l'organisation "Kiabi" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Globex"
    Et j'ai gagné "Audit SI 2027"
    Quand je liste mes organisations « Contactée » ou « Cliente »
    Alors la liste affiche :
      | nom    | statut    |
      | Globex | Cliente   |
      | Safran | Contactée |
