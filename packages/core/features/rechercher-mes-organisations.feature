# language: fr
@SearchProspectedOrganizations
Fonctionnalité: Rechercher parmi mes organisations
  En tant que prospecteur
  Je veux parcourir et rechercher les organisations que je prospecte
  Afin de retrouver rapidement celle que je cherche

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: Je ne vois que les organisations de mon organisation, les plus récentes d'abord
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "ACME" fait partie de mes organisations avec :
      | forme juridique | SAS        |
      | ville           | Strasbourg |
    Et l'organisation "Globex" fait partie de mes organisations
    Et l'organisation "Initech" appartient à "Concurrent"
    Quand je liste mes organisations
    Alors je trouve 2 organisations
    Et il n'y a pas de suite
    Et la liste affiche :
      | nom      | ville      |
      | Globex   |            |
      | ACME SAS | Strasbourg |

  Scénario: Je recherche par le début de la raison sociale ou de l'e-mail
    Soit l'organisation "ACME" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations avec :
      | e-mail | acme.partner@globex.test |
    Et l'organisation "Initech" fait partie de mes organisations
    Quand je cherche "acme" dans mes organisations
    Alors je trouve 2 organisations
    Et la liste affiche :
      | nom    |
      | Globex |
      | ACME   |

  Scénario: Une recherche par texte ne compte pas toutes les organisations trouvées
    Soit l'organisation "ACME" fait partie de mes organisations
    Quand je cherche "acme" dans mes organisations
    Alors les organisations trouvées ne sont pas comptées

  Scénario: Je trouve une organisation par le début de sa ville
    Soit l'organisation "Kuhn" fait partie de mes organisations avec :
      | forme juridique | SAS     |
      | ville           | Saverne |
    Et l'organisation "Globex" fait partie de mes organisations avec :
      | ville | Strasbourg |
    Quand je cherche "saver" dans mes organisations
    Alors la liste affiche :
      | nom      | ville   |
      | Kuhn SAS | Saverne |

  Scénario: Je trouve une organisation par ses contacts, par le début de leur nom, et je vois lesquels
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et le contact "Ada Lovelace" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Quand je cherche "bonn" dans mes organisations
    Alors la liste affiche :
      | nom    | contacts trouvés |
      | Safran | Nicolas Bonnet   |

  Scénario: Je trouve une organisation par ses contacts, chacune avec les siens
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Léa Bonneau" de "Globex"
    Quand je cherche "bonn" dans mes organisations
    Alors la liste affiche :
      | nom    | contacts trouvés |
      | Globex | Léa Bonneau      |
      | Safran | Nicolas Bonnet   |

  Scénario: Je trouve une organisation par plusieurs de ses contacts, et je les vois tous
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et le contact "Léa Bonneau" de "Safran"
    Quand je cherche "bonn" dans mes organisations
    Alors la liste affiche :
      | nom    | contacts trouvés            |
      | Safran | Nicolas Bonnet, Léa Bonneau |

  Scénario: Je trouve une organisation par ses contacts seulement avec le droit aux données personnelles, sans lui je lis leur nom masqué
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand je cherche "bonn" dans mes organisations
    Alors je trouve 0 organisation

  Scénario: Je trouve une organisation par ses contacts et par son nom, et elle n'est listée qu'une fois
    Soit l'organisation "Bonnet Frères" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Bonnet Frères"
    Quand je cherche "bonnet" dans mes organisations
    Alors la liste affiche :
      | nom           | contacts trouvés |
      | Bonnet Frères | Nicolas Bonnet   |

  Scénario: Je trouve une organisation par ses contacts ou par son nom, les plus récentes d'abord, par tranches
    Soit l'organisation "Bonnet Frères" fait partie de mes organisations
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Bonnet Industries" fait partie de mes organisations
    Quand je cherche "bonnet" dans mes organisations, 2 à la fois
    Alors la liste affiche :
      | nom               |
      | Bonnet Industries |
      | Safran            |
    Quand je demande la suite
    Alors la liste affiche :
      | nom           |
      | Bonnet Frères |
    Et il n'y a pas de suite

  Scénario: Je trouve une organisation par ses contacts aussi dans l'ordre du dernier échange
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Quand je cherche "bonnet" dans mes organisations, du dernier échange le plus ancien au plus récent
    Alors la liste affiche :
      | nom    | contacts trouvés |
      | Safran | Nicolas Bonnet   |

  Scénario: Je trouve une organisation sans souci des accents, des majuscules, des espaces ni de la ponctuation
    Soit l'organisation "Société Générale d'Électricité" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Quand je cherche "SOCIETE gen" dans mes organisations
    Alors la liste affiche :
      | nom                            |
      | Société Générale d'Électricité |

  Scénario: Ce qui est cherché commence le nom, il ne se trouve pas au milieu
    Soit l'organisation "Société Générale" fait partie de mes organisations
    Quand je cherche "generale" dans mes organisations
    Alors je trouve 0 organisation

  Scénario: Les organisations arrivent par tranches, chacune après la précédente
    Soit 5 organisations font partie de mes organisations
    Quand je liste mes organisations, 2 à la fois
    Alors la liste affiche :
      | nom             |
      | Organisation 05 |
      | Organisation 04 |
    Et il y a une suite
    Quand je demande la suite
    Alors la liste affiche :
      | nom             |
      | Organisation 03 |
      | Organisation 02 |
    Quand je demande la suite
    Alors la liste affiche :
      | nom             |
      | Organisation 01 |
    Et il n'y a pas de suite

  Scénario: Sans organisation, la liste est vide
    Quand je liste mes organisations
    Alors je trouve 0 organisation
    Et il n'y a pas de suite

  Scénario: Chaque organisation donne son dernier échange et son prochain
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 17/11/2026 à 9h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           | prochain échange          |
      | Safran | Appel du 17/11/2026 09:00 | Visio du 29/11/2026 18:45 |

  Scénario: Un échange manqué est le dernier échange
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 17/11/2026 à 15h00
    Et j'ai marqué cette visio manquée
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange           | prochain échange |
      | Safran | Visio du 17/11/2026 14:00 |                  |

  Scénario: Un échange passé que personne n'a marqué n'est ni le dernier ni le prochain
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 16/11/2026 à 10h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 17/11/2026 à 14h00
    Et nous sommes le 18/11/2026 à 10h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | dernier échange | prochain échange |
      | Safran |                 |                  |

  Scénario: Les actions ouvertes sont celles de l'organisation et de ses contacts, la prochaine est la plus proche
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 13/11/2026 à 10h00
    Et j'ai noté à faire pour "Safran" "Préparer la proposition" pour le 25/11/2026
    Et j'ai noté à faire pour "Nicolas Bonnet" "Envoyer mon CV" pour le 20/11/2026
    Et j'ai noté à faire pour "Nicolas Bonnet" "Relancer" pour le 14/11/2026
    Et j'ai coché "Relancer"
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | actions ouvertes | prochaine action |
      | Safran | 2                | 20/11/2026       |

  Scénario: Chaque organisation donne son nombre de contacts
    Soit l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et le contact "Ada Lovelace" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | contacts |
      | Globex | 0        |
      | Safran | 2        |

  Scénario: Je liste mes organisations du dernier échange le plus ancien au plus récent, celles sans échange d'abord
    Soit l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Globex"
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 16/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 10/11/2026 à 9h00
    Quand je liste mes organisations du dernier échange le plus ancien au plus récent
    Alors la liste affiche :
      | nom     | dernier échange           |
      | Initech |                           |
      | Globex  | Appel du 10/11/2026 09:00 |
      | Safran  | Appel du 16/11/2026 09:00 |

  Scénario: Je liste mes organisations du dernier échange le plus récent au plus ancien, celles sans échange à la fin
    Soit l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Globex"
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 16/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 10/11/2026 à 9h00
    Quand je liste mes organisations du dernier échange le plus récent au plus ancien
    Alors la liste affiche :
      | nom     | dernier échange           |
      | Safran  | Appel du 16/11/2026 09:00 |
      | Globex  | Appel du 10/11/2026 09:00 |
      | Initech |                           |

  Scénario: L'ordre du dernier échange s'applique aux organisations que je cherche
    Soit l'organisation "Safran Aircraft" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran Aircraft"
    Et l'organisation "Safran Nacelles" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Safran Nacelles"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 10/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 16/11/2026 à 9h00
    Quand je cherche "safran" dans mes organisations, du dernier échange le plus ancien au plus récent
    Alors la liste affiche :
      | nom             |
      | Safran Aircraft |
      | Safran Nacelles |

  Scénario: Les organisations dans l'ordre du dernier échange viennent par tranches
    Soit l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Globex"
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 16/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 10/11/2026 à 9h00
    Quand je liste mes organisations du dernier échange le plus ancien au plus récent, 2 à la fois
    Alors la liste affiche :
      | nom     |
      | Initech |
      | Globex  |
    Quand je demande la suite
    Alors la liste affiche :
      | nom    |
      | Safran |
    Et il n'y a pas de suite

  Scénario: Sans prochaine étape, je ne vois que les organisations sans échange à venir ni action ouverte
    Soit l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et l'organisation "Globex" fait partie de mes organisations
    Et l'organisation "Umbrella" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Umbrella"
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Et j'ai noté à faire pour "Globex" "Préparer la proposition" pour le 25/11/2026
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 16/11/2026 à 9h00
    Quand je liste mes organisations sans prochaine étape
    Alors la liste affiche :
      | nom      |
      | Umbrella |
      | Initech  |

  Scénario: Sans prochaine étape s'applique aux organisations que je cherche
    Soit l'organisation "Safran Aircraft" fait partie de mes organisations
    Et l'organisation "Safran Nacelles" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté à faire pour "Safran Nacelles" "Préparer la proposition" pour le 25/11/2026
    Quand je cherche "safran" dans mes organisations sans prochaine étape
    Alors la liste affiche :
      | nom             |
      | Safran Aircraft |

  Scénario: Une organisation que je ne prospecte plus ne prend pas de place dans une tranche dans l'ordre du dernier échange
    Soit l'organisation "Initech" fait partie de mes organisations
    Et l'organisation "Globex" fait partie de mes organisations
    Et l'organisation "Umbrella" fait partie de mes organisations
    Et le suivi des organisations est recalculé
    Quand j'arrête de prospecter "Globex"
    Et je liste mes organisations du dernier échange le plus ancien au plus récent, 2 à la fois
    Alors la liste affiche :
      | nom      |
      | Umbrella |
      | Initech  |
    Et il n'y a pas de suite
