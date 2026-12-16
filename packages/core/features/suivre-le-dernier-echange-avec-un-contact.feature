# language: fr
@TrackContactFollowUp @ConsultLastExchangesOfContacts
Fonctionnalité: Suivre le dernier échange avec un contact
  En tant que prospecteur
  Je veux connaître le dernier échange fait ou manqué avec chacun de mes contacts
  Afin de savoir d'un coup d'œil à qui je n'ai pas parlé depuis longtemps

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et le contact "Claire Martin" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00

  Scénario: Un contact sans échange n'a pas de dernier échange
    Quand je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange |
      | Nicolas Bonnet |                 |

  Scénario: Un échange noté fait devient le dernier
    Quand je note un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
      | Claire Martin  |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Appel du 15/11/2026 09:00 |
      | Claire Martin  |                           |

  Scénario: Un échange manqué compte aussi
    Quand je note un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00 qui n'a pas abouti
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Appel du 15/11/2026 09:00 |

  Scénario: Le plus récent des échanges est le dernier
    Soit j'ai noté un e-mail envoyé à "Nicolas Bonnet" le 14/11/2026 à 11h00
    Quand je note un appel envoyé à "Nicolas Bonnet" le 12/11/2026 à 9h00
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange            |
      | Nicolas Bonnet | E-mail du 14/11/2026 11:00 |

  Scénario: Un échange planifié passé que personne n'a marqué ne compte pas
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 16/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Quand je note un e-mail envoyé à "Nicolas Bonnet" le 10/11/2026 à 11h00
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange            |
      | Nicolas Bonnet | E-mail du 10/11/2026 11:00 |

  Scénario: Un échange planifié marqué fait devient le dernier
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Quand je marque cette visio faite
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Visio du 17/11/2026 14:00 |

  Scénario: Un échange supprimé n'est plus le dernier
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio faite
    Quand je supprime cet échange
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange |
      | Nicolas Bonnet |                 |

  Scénario: Un échange planifié marqué manqué devient le dernier
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Quand je marque cette visio manquée
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Visio du 17/11/2026 14:00 |

  Scénario: Un échange corrigé est le dernier à son nouveau moment
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio faite
    Quand je corrige cet échange :
      | moment | 17/11/2026 11:00 |
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Visio du 17/11/2026 11:00 |

  Scénario: L'échange qui vient de changer compte même quand l'historique du contact est en retard
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et l'historique des contacts est en retard sur leurs échanges
    Et nous sommes le 17/11/2026 à 15h00
    Quand je marque cette visio faite
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Visio du 17/11/2026 14:00 |

  Scénario: L'échange qui vient d'être supprimé ne compte plus même quand l'historique du contact est en retard
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio faite
    Et l'historique des contacts est en retard sur leurs échanges
    Quand je supprime cet échange
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange |
      | Nicolas Bonnet |                 |

  @RebuildFollowUps
  Scénario: Le recalcul du suivi retrouve le dernier échange de chaque contact
    Soit les réactions aux gestes n'ont pas encore suivi
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand le suivi des contacts est recalculé
    Et je consulte le dernier échange de mes contacts :
      | Nicolas Bonnet |
      | Claire Martin  |
    Alors je vois le dernier échange de mes contacts :
      | contact        | dernier échange           |
      | Nicolas Bonnet | Appel du 15/11/2026 09:00 |
      | Claire Martin  |                           |
