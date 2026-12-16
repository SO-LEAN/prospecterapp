# language: fr
@SearchProspectedOrganizations @ConsultOrganization @GetContactsTemperatures @TrackFollowUp @TrackContactFollowUp
Fonctionnalité: La température d'une organisation et d'un contact
  En tant que prospecteur
  Je veux voir où la relation est chaude et où elle refroidit
  Sans avoir à la saisir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 01/12/2026 à 10h00

  Plan du scénario: La température d'une organisation suit son dernier échange tenu
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le <date> à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température   |
      | Safran | <température> |

    Exemples:
      | date       | température |
      | 25/11/2026 | orange      |
      | 10/11/2026 | jaune       |
      | 15/09/2026 | bleu clair  |
      | 02/06/2026 | bleu foncé  |

  Scénario: Sans échange tenu, une organisation est grise
    Soit j'ai noté un e-mail envoyé à "Nicolas Bonnet" le 30/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | gris        |

  Scénario: L'organisation prend la température de son contact le plus chaud
    Soit le contact "Julie Martin" de "Safran"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai noté un e-mail reçu de "Julie Martin" le 25/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | orange      |

  Scénario: Elle refroidit avec le temps, sans nouveau fait
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 25/11/2026 à 9h00
    Et nous sommes le 20/12/2026 à 10h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | jaune       |

  Scénario: Une opportunité ouverte rend l'organisation rouge
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | rouge       |

  Plan du scénario: Close ou effacée, l'opportunité ne réchauffe plus
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et <geste>
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | bleu foncé  |

    Exemples:
      | geste                                            |
      | j'ai gagné "Audit SI 2027"                       |
      | j'ai perdu "Audit SI 2027" pour la raison "Prix" |
      | j'efface l'opportunité "Audit SI 2027"           |

  Scénario: L'ouverture d'une opportunité perdue, livrée après sa perte, ne réchauffe pas
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai perdu "Audit SI 2027" pour la raison "Prix"
    Quand l'ouverture de "Audit SI 2027" est publiée de nouveau
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | gris        |

  Scénario: Recalculé, le suivi d'une organisation garde ses opportunités ouvertes
    Soit les réactions aux gestes n'ont pas encore suivi
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Quand le suivi des organisations est recalculé
    Et je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | rouge       |

  Scénario: Filtrer les organisations sur des températures
    Soit l'organisation "Kiabi" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Jean Dupont" de "Globex"
    Et le suivi des organisations est recalculé
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai noté un appel envoyé à "Jean Dupont" le 25/11/2026 à 9h00
    Quand je liste mes organisations de température « bleu foncé » ou « gris »
    Alors la liste affiche :
      | nom    | température |
      | Kiabi  | gris        |
      | Safran | bleu foncé  |

  Plan du scénario: Trier les organisations par température
    Soit l'organisation "Kiabi" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Jean Dupont" de "Globex"
    Et le suivi des organisations est recalculé
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai noté un appel envoyé à "Jean Dupont" le 25/11/2026 à 9h00
    Quand je liste mes organisations <ordre>
    Alors la liste affiche :
      | nom      | température   |
      | <nom 1>  | <première>    |
      | <nom 2>  | <deuxième>    |
      | <nom 3>  | <troisième>   |

    Exemples:
      | ordre                                | nom 1  | première | nom 2  | deuxième   | nom 3  | troisième  |
      | de la plus chaude à la plus froide   | Globex | orange   | Safran | bleu foncé | Kiabi  | gris       |
      | de la plus froide à la plus chaude   | Kiabi  | gris     | Safran | bleu foncé | Globex | orange     |

  Scénario: La fiche d'une organisation donne sa température
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 10/11/2026 à 9h00
    Quand je consulte l'organisation "Safran"
    Alors je vois l'organisation :
      | raison sociale | Safran |
      | température    | jaune  |

  Plan du scénario: La température d'un contact suit son dernier échange tenu
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le <date> à 9h00
    Quand je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors je vois la température de mes contacts :
      | contact        | température   |
      | Nicolas Bonnet | <température> |

    Exemples:
      | date       | température |
      | 25/11/2026 | orange      |
      | 02/06/2026 | bleu foncé  |

  Scénario: Sans échange tenu, un contact est gris
    Soit j'ai noté un e-mail envoyé à "Nicolas Bonnet" le 30/11/2026 à 9h00
    Quand je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | gris        |

  Scénario: Un échange tenu avec l'organisation seule ne réchauffe pas ses contacts
    Soit j'ai noté un appel envoyé à "Safran" elle-même le 25/11/2026 à 9h00
    Quand je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | gris        |

  Scénario: La température d'un contact refroidit avec le temps, sans nouveau fait
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 25/11/2026 à 9h00
    Et nous sommes le 20/12/2026 à 10h00
    Quand je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | jaune       |

  Scénario: Une opportunité ouverte rend son interlocuteur rouge
    Soit le contact "Julie Martin" de "Safran"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran" et le contact "Nicolas Bonnet"
    Quand je consulte la température de mes contacts :
      | Nicolas Bonnet |
      | Julie Martin   |
    Alors je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | rouge       |
      | Julie Martin   | gris        |

  Scénario: Recalculé, le suivi garde l'interlocuteur des opportunités ouvertes
    Soit les réactions aux gestes n'ont pas encore suivi
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran" et le contact "Nicolas Bonnet"
    Quand le suivi des organisations est recalculé
    Et je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | rouge       |

  Scénario: Un échange planifié à venir ne réchauffe ni l'organisation ni son contact
    Soit j'ai planifié une visio avec "Nicolas Bonnet" le 05/12/2026 à 9h00
    Quand je liste mes organisations
    Et je consulte la température de mes contacts :
      | Nicolas Bonnet |
    Alors la liste affiche :
      | nom    | température |
      | Safran | gris        |
    Et je vois la température de mes contacts :
      | contact        | température |
      | Nicolas Bonnet | gris        |
