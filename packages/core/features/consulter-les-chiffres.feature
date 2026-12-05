# language: fr
@ConsultFigures
Fonctionnalité: Consulter les chiffres
  En tant que membre d'un compte
  Je veux connaître les chiffres de mon compte
  Afin de mesurer ma prospection

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Michel"

  Scénario: Avant tout recalcul, les chiffres sont à zéro
    Soit je commence à prospecter l'organisation :
      | raison sociale | ACME |
    Alors mes chiffres sont :
      | organisations prospectées   | 0 |
      | organisations géolocalisées | 0 |
      | contacts                    | 0 |
      | échanges                    | 0 |
      | échanges du mois            | 0 |

  Scénario: Un compte sans aucun fait a tous ses chiffres à zéro
    Soit l'organisation "Globex" qui utilise Prospecter
    Et "Paul" est membre de "Globex" avec le droit aux données personnelles
    Et les chiffres ont été recalculés
    Et je commence à prospecter l'organisation :
      | raison sociale | ACME |
    Quand je suis connecté en tant que "Paul"
    Alors mes chiffres sont :
      | organisations prospectées   | 0 |
      | organisations géolocalisées | 0 |
      | contacts                    | 0 |
      | échanges                    | 0 |
      | échanges du mois            | 0 |

  Scénario: Les échanges du mois sont ceux du mois courant, en UTC
    Soit les chiffres ont été recalculés
    Et l'organisation "ACME" fait partie de mes organisations
    Et "Michel" a noté le 31/10/2026 à 23h40 un appel reçu de "ACME" elle-même à 23h30 : "Noté à Paris le 31 octobre"
    Et "Michel" a noté le 01/11/2026 à 00h40 un appel reçu de "ACME" elle-même à 00h30 : "Noté à Paris le 1er novembre, en octobre en UTC"
    Et "Michel" a noté le 01/11/2026 à 01h40 un appel reçu de "ACME" elle-même à 01h30 : "En novembre partout"
    Quand nous sommes le 01/11/2026 à 12h00
    Alors mes chiffres sont :
      | échanges         | 3 |
      | échanges du mois | 1 |
    Et nous sommes le 31/10/2026 à 12h00
    Et mes chiffres sont :
      | échanges         | 3 |
      | échanges du mois | 2 |

  Scénario: Les échanges par mois sont ceux des six derniers mois, le mois courant compris
    Soit les chiffres ont été recalculés
    Et l'organisation "ACME" fait partie de mes organisations
    Et j'ai noté ces appels reçus de "ACME" elle-même :
      | jour       | appels |
      | 31/05/2026 | 2      |
      | 01/06/2026 | 1      |
      | 15/10/2026 | 3      |
      | 15/11/2026 | 5      |
    Quand nous sommes le 27/11/2026 à 12h00
    Alors mes échanges par mois sont :
      | 2026-06 | 1 |
      | 2026-07 | 0 |
      | 2026-08 | 0 |
      | 2026-09 | 0 |
      | 2026-10 | 3 |
      | 2026-11 | 5 |

  Scénario: Avant tout recalcul, les échanges par mois sont à zéro
    Soit l'organisation "ACME" fait partie de mes organisations
    Et j'ai noté ces appels reçus de "ACME" elle-même :
      | jour       | appels |
      | 15/11/2026 | 1      |
    Quand nous sommes le 27/01/2027 à 12h00
    Alors mes échanges par mois sont :
      | 2026-08 | 0 |
      | 2026-09 | 0 |
      | 2026-10 | 0 |
      | 2026-11 | 0 |
      | 2026-12 | 0 |
      | 2027-01 | 0 |

  Scénario: Les organisations non géolocalisées sont les organisations prospectées qui ne sont pas placées sur la carte
    Soit le géocodeur situe "Strasbourg" en 7.75, 48.58
    Et les chiffres ont été recalculés
    Et je commence à prospecter l'organisation :
      | raison sociale | ACME       |
      | ville          | Strasbourg |
    Et je commence à prospecter l'organisation :
      | raison sociale | Globex     |
      | ville          | Nulle-part |
    Et je commence à prospecter l'organisation :
      | raison sociale | Initech |
    Alors mes chiffres sont :
      | organisations prospectées      | 3 |
      | organisations géolocalisées    | 1 |
      | organisations non géolocalisées | 2 |

  Scénario: Les organisations placées par région : les trois régions qui en comptent le plus, puis les autres
    Soit le géocodeur connaît les communes :
      | lieu       | commune |
      | Paris      | 75102   |
      | Strasbourg | 67482   |
      | Lyon       | 69382   |
      | Toulouse   | 31555   |
      | Lille      | 59350   |
    Et les chiffres ont été recalculés
    Et je prospecte des organisations dans ces villes :
      | ville      | organisations |
      | Paris      | 3             |
      | Strasbourg | 2             |
      | Lyon       | 1             |
      | Toulouse   | 1             |
      | Lille      | 1             |
    Alors mes organisations placées par région sont :
      | Île-de-France        | 3 |
      | Grand Est            | 2 |
      | Auvergne-Rhône-Alpes | 1 |
      | ailleurs             | 2 |
    Et mes chiffres sont :
      | organisations géolocalisées | 8 |

  Scénario: Au-delà de 1 000 organisations placées, les régions les comptent toutes
    Soit les chiffres ont été recalculés
    Et Reporting a reçu les faits d'organisations placées dans ces communes :
      | commune | organisations |
      | 75102   | 700           |
      | 67482   | 500           |
    Alors mes organisations placées par région sont :
      | Île-de-France | 700 |
      | Grand Est     | 500 |
      | ailleurs      | 0   |
    Et mes chiffres sont :
      | organisations géolocalisées | 1200 |

  Scénario: Une organisation placée à l'étranger compte parmi les autres
    Soit les chiffres ont été recalculés
    Et Reporting a reçu les faits d'organisations placées dans ces communes :
      | commune | pays | organisations |
      | 67482   | FR   | 2             |
      | 67482   | DE   | 1             |
    Alors mes organisations placées par région sont :
      | Grand Est | 2 |
      | ailleurs  | 1 |
    Et mes chiffres sont :
      | organisations géolocalisées | 3 |
