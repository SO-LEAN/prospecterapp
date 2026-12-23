# language: fr
@ArrangeContacts @RebuildFollowUps @ViewContactsIntents
Fonctionnalité: Trier et filtrer mes contacts par température
  En tant que prospecteur
  Je veux voir d'abord les contacts qui refroidissent
  Sans passer par leurs organisations

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Paul Durand" de "Safran"
    Et le contact "Julie Martin" de "Safran"
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 01/12/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 25/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Julie Martin" le 02/06/2026 à 9h00

  Scénario: Filtrer par température
    Quand je liste mes contacts de température « bleu foncé »
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Julie  | Martin |

  Scénario: Le filtre accepte plusieurs températures, dont le gris des contacts sans échange tenu
    Quand je liste mes contacts de température « bleu foncé » ou « gris »
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Julie  | Martin |
      | Paul   | Durand |

  Scénario: Les plus froids d'abord, ceux sans échange tenu en tête
    Quand je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Paul    | Durand |
      | Julie   | Martin |
      | Nicolas | Bonnet |

  Scénario: Les plus chauds d'abord, l'interlocuteur d'une opportunité ouverte en tête
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran" et le contact "Julie Martin"
    Quand je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Julie   | Martin |
      | Nicolas | Bonnet |
      | Paul    | Durand |

  Scénario: À température égale, les plus récents d'abord
    Soit le contact "Léa Petit" de "Safran"
    Quand je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Léa     | Petit  |
      | Paul    | Durand |
      | Julie   | Martin |
      | Nicolas | Bonnet |

  Scénario: Filtrés sans tri, les plus récents d'abord
    Soit le contact "Léa Petit" de "Safran"
    Quand je liste mes contacts de température « orange » ou « gris »
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Léa     | Petit  |
      | Nicolas | Bonnet |
      | Paul    | Durand |

  Scénario: Le filtre se combine avec la recherche par nom
    Soit le contact "Julien Roux" de "Safran"
    Et j'ai noté un appel envoyé à "Julien Roux" le 02/06/2026 à 9h00
    Quand je cherche "Julie" parmi mes contacts de température « bleu foncé »
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Julien | Roux   |
      | Julie  | Martin |

  Scénario: Le tri se combine avec l'option qui masque les contacts que détient un autre membre
    Soit "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 05/12/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je liste mes contacts du plus froid au plus chaud sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Paul    | Durand |
      | Julie   | Martin |
      | Nicolas | Bonnet |

  Scénario: Le tri se lit par tranches
    Quand je liste mes contacts du plus froid au plus chaud par tranches de 2
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Paul   | Durand |
      | Julie  | Martin |
    Quand je demande la tranche suivante
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
    Et c'est la dernière tranche

  Scénario: Une dernière tranche pleine est bien la dernière
    Soit le contact "Léa Petit" de "Safran"
    Quand je liste mes contacts du plus froid au plus chaud par tranches de 2
    Et je demande la tranche suivante
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Julie   | Martin |
      | Nicolas | Bonnet |
    Et c'est la dernière tranche

  Scénario: Un contact sorti du filtre entre deux tranches clôt la liste
    Quand je liste mes contacts de température « bleu foncé » ou « gris » par tranches de 1
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Julie  | Martin |
    Soit j'ai noté un appel envoyé à "Julie Martin" le 30/11/2026 à 9h00
    Quand je demande la tranche suivante
    Alors la liste des contacts est vide
    Et c'est la dernière tranche

  Scénario: Du plus chaud au plus froid, les contacts sans conversation en dernier, le plus récemment connu d'abord
    Soit le contact "Léa Petit" de "Safran"
    Quand je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
      | Julie   | Martin |
      | Léa     | Petit  |
      | Paul    | Durand |

  Scénario: À température égale, la conversation la plus ancienne d'abord du plus froid au plus chaud
    Soit le contact "Marc Leroy" de "Safran"
    Et j'ai noté un appel envoyé à "Marc Leroy" le 01/07/2026 à 9h00
    Quand je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Paul    | Durand |
      | Julie   | Martin |
      | Marc    | Leroy  |
      | Nicolas | Bonnet |

  Scénario: À température égale, la conversation la plus récente d'abord du plus chaud au plus froid
    Soit le contact "Marc Leroy" de "Safran"
    Et j'ai noté un appel envoyé à "Marc Leroy" le 01/07/2026 à 9h00
    Quand je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
      | Marc    | Leroy  |
      | Julie   | Martin |
      | Paul    | Durand |

  Scénario: Du plus froid au plus chaud, à conversation au même moment, le plus récemment connu d'abord
    Soit nous sommes le 01/12/2026 à 11h00
    Et le contact "Marc Leroy" de "Safran"
    Et j'ai noté un appel envoyé à "Marc Leroy" le 02/06/2026 à 9h00
    Quand je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Paul    | Durand |
      | Marc    | Leroy  |
      | Julie   | Martin |
      | Nicolas | Bonnet |

  Scénario: Du plus chaud au plus froid, à conversation au même moment, le plus récemment connu d'abord
    Soit nous sommes le 01/12/2026 à 11h00
    Et le contact "Marc Leroy" de "Safran"
    Et j'ai noté un appel envoyé à "Marc Leroy" le 02/06/2026 à 9h00
    Quand je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
      | Marc    | Leroy  |
      | Julie   | Martin |
      | Paul    | Durand |

  Scénario: Parmi les plus chauds, le plus récemment connu d'abord
    Soit le contact "Marc Leroy" de "Safran"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran" et le contact "Julie Martin"
    Et j'ai ouvert l'opportunité "Migration 2027" avec "Safran" et le contact "Marc Leroy"
    Quand je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Marc    | Leroy  |
      | Julie   | Martin |
      | Nicolas | Bonnet |
      | Paul    | Durand |

  Scénario: Une opportunité perdue ne réchauffe plus son interlocuteur
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran" et le contact "Paul Durand"
    Quand je perds "Audit SI 2027" pour la raison "Prix", avec le commentaire "Trop cher"
    Et je liste mes contacts du plus chaud au plus froid
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
      | Julie   | Martin |
      | Paul    | Durand |

  Scénario: Un contact retiré de sa dernière organisation n'est plus listé
    Quand je retire le contact "Julie Martin" de "Safran"
    Et je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Paul    | Durand |
      | Nicolas | Bonnet |

  Scénario: Un contact que j'enregistre est listé parmi les plus froids
    Quand j'enregistre le contact "Léa Petit" pour "Safran" :
      | prénom | Léa   |
      | nom    | Petit |
    Et je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Léa     | Petit  |
      | Paul    | Durand |
      | Julie   | Martin |
      | Nicolas | Bonnet |

  Scénario: Triée par température, la liste dit ce que je peux faire de mes contacts
    Quand je liste mes contacts du plus froid au plus chaud
    Alors je peux sur mes contacts :
      | chercher par texte      |
      | enregistrer un contact  |
      | reconnaître un appelant |

  Scénario: Sans le droit aux données personnelles, la liste triée par température ne propose que la recherche
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand je liste mes contacts du plus froid au plus chaud
    Alors je peux sur mes contacts :
      | chercher par texte |

  Scénario: Le recalcul du suivi range dans la liste les contacts que mon compte connaît
    Soit le contact "Léa Petit" de "Safran", enregistré avant que la liste des contacts les range
    Quand le suivi des contacts est recalculé
    Et je liste mes contacts du plus froid au plus chaud
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Léa     | Petit  |
      | Paul    | Durand |
      | Julie   | Martin |
      | Nicolas | Bonnet |
