# language: fr
@ViewSleepingOpportunities @KeepExchangeFact
Fonctionnalité: Les opportunités qui dorment
  En tant que prospecteur
  Je veux voir les affaires que je laisse s'endormir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/11/2026 à 10h00

  Scénario: Sans activité depuis plus de 14 jours, elle dort
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai fait passer "Audit SI 2027" à l'étape "Proposition"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | organisation | étape       | jours sans activité |
      | Audit SI 2027 | Safran SA    | Proposition | 21                  |

  Scénario: Un changement d'étape la réveille
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je fais passer "Audit SI 2027" à l'étape "Entretiens client"
    Et je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Une correction la réveille
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je renomme l'opportunité "Audit SI 2027" en "Audit SI 2028"
    Et je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Un échange lié la réveille
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Et je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Lier un échange ancien la réveille
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je lie l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom      | jours sans activité |
      | TMA 2027 | 21                  |

  Scénario: Une opportunité close ne dort jamais
    Soit j'ai ouvert l'opportunité "Refonte e-commerce" avec "Safran SA"
    Et j'ai perdu "Refonte e-commerce" pour la raison "Prix"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Un échange lié à venir la garde éveillée
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Un échange lié passé compte à son moment
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et nous sommes le 24/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 16                  |

  Scénario: Le dernier de ses échanges liés compte
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 20/11/2026 à 10h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 25/11/2026 à 10h00
    Et nous sommes le 06/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Un échange lié annulé ne la garde pas éveillée
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et j'ai annulé cette visio
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 21                  |

  Scénario: La création d'un échange annulé, publiée de nouveau, ne la garde pas éveillée
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et j'ai annulé cette visio
    Et nous sommes le 01/12/2026 à 10h00
    Quand la création de cet échange est publiée de nouveau
    Et je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 21                  |

  Scénario: Elle s'endort avec le temps, sans nouveau fait
    Soit nous sommes le 25/11/2026 à 10h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom      | étape      | jours sans activité |
      | TMA 2027 | Découverte | 15                  |

  Scénario: Le membre choisit après combien de jours une opportunité dort
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment depuis plus de 30 jours
    Alors aucune opportunité ne dort

  Scénario: La plus endormie d'abord
    Soit nous sommes le 15/11/2026 à 10h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 10/11/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 20/11/2026 à 10h00
    Et j'ai ouvert l'opportunité "Recette 2027" avec "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 30                  |
      | TMA 2027      | 25                  |
      | Recette 2027  | 20                  |

  Scénario: À égalité, par ordre alphabétique
    Soit j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 21                  |
      | TMA 2027      | 21                  |

  Scénario: Le même jour, la plus ancienne activité d'abord
    Soit nous sommes le 10/11/2026 à 9h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 10/11/2026 à 11h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | TMA 2027      | 21                  |
      | Audit SI 2027 | 21                  |

  Scénario: Seuls ses propres échanges liés la gardent éveillée
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Et nous sommes le 01/12/2026 à 10h00
    Quand je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 21                  |
