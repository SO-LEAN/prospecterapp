# language: fr
@RebuildExchangeFacts @ViewSleepingOpportunities
Fonctionnalité: Reconstruire les moments des échanges des ventes
  En tant que mainteneur de Prospecter
  Je veux que les ventes retrouvent le moment de chaque échange depuis la prospection
  Afin que les opportunités qui dorment restent justes quand ces moments manquent

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/11/2026 à 10h00

  Scénario: Un échange lié à venir la garde de nouveau éveillée
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et nous sommes le 01/12/2026 à 10h00
    Et les ventes ont perdu les moments des échanges de "SOLEAN IT"
    Quand les moments des échanges des ventes sont reconstruits
    Et je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort

  Scénario: Un échange annulé reste sans moment
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et j'ai annulé cette visio
    Et nous sommes le 01/12/2026 à 10h00
    Et les ventes ont perdu les moments des échanges de "SOLEAN IT"
    Quand les moments des échanges des ventes sont reconstruits
    Et je consulte les opportunités qui dorment
    Alors les opportunités qui dorment sont :
      | nom           | jours sans activité |
      | Audit SI 2027 | 21                  |

  Scénario: Reconstruire un seul compte
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 08/12/2026 à 10h00
    Et nous sommes le 01/12/2026 à 10h00
    Et les ventes ont perdu les moments des échanges de "SOLEAN IT"
    Quand les moments des échanges des ventes de "SOLEAN IT" sont reconstruits
    Et je consulte les opportunités qui dorment
    Alors aucune opportunité ne dort
