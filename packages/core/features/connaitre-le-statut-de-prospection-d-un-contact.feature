# language: fr
@TrackContactFollowUp @ConsultProspectingStatusesOfContacts
Fonctionnalité: Le statut de prospection de chaque contact se déduit de ses échanges
  En tant que prospecteur
  Je veux voir où j'en suis avec chacun de mes contacts
  Sans avoir à le saisir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00

  Scénario: Sans échange, un contact n'a jamais été contacté
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | Jamais contacté |

  Scénario: Un échange tenu met le contact en conversation
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | En conversation |

  Plan du scénario: Un échange sans réponse rend le contact contacté
    Soit <échange>
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut   |
      | Nicolas Bonnet | Contacté |

    Exemples:
      | échange                                                                              |
      | j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00         |
      | j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 qui n'a pas abouti |
      | j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45                  |

  Scénario: Le statut ne recule pas avec le temps
    Soit j'ai noté un e-mail reçu de "Nicolas Bonnet" le 16/05/2026 à 9h00
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | En conversation |

  Scénario: Il recule quand ses échanges tenus sont effacés
    Soit j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 16/11/2026 à 11h00
    Et nous sommes le 16/11/2026 à 12h00
    Et j'ai marqué cette visio faite
    Quand je supprime cet échange
    Et je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut   |
      | Nicolas Bonnet | Contacté |

  Scénario: Chaque contact a son propre statut
    Soit le contact "Julie Martin" de "Safran"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 14/11/2026 à 9h00
    Et j'ai noté un e-mail envoyé à "Julie Martin" le 15/11/2026 à 9h00
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
      | Julie Martin   |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | En conversation |
      | Julie Martin   | Contacté        |

  Scénario: Un échange avec l'organisation elle-même ne change pas ses contacts
    Soit j'ai noté un appel envoyé à "Safran" elle-même le 15/11/2026 à 9h00
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | Jamais contacté |

  Scénario: Un contact de plusieurs organisations a un seul statut, tiré de tous ses échanges
    Soit l'organisation "Kiabi" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Kiabi"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | En conversation |

  Scénario: Un contact n'est jamais client
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Quand je consulte le statut de prospection de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Nicolas Bonnet | En conversation |

  Scénario: Les contacts d'un autre compte n'ont jamais été contactés
    Soit l'organisation "Initech" qui utilise Prospecter
    Et l'organisation "Globex" appartient à "Initech"
    Et le contact "Linus Torvalds" de "Globex"
    Et je suis connecté en tant que prospecteur de "Initech"
    Et j'ai noté un appel envoyé à "Linus Torvalds" le 15/11/2026 à 9h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je consulte le statut de prospection de mes contacts :
      | Linus Torvalds |
    Alors je vois le statut de prospection de mes contacts :
      | contact        | statut          |
      | Linus Torvalds | Jamais contacté |
