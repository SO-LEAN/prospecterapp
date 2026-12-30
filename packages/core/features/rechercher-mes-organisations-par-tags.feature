# language: fr
@SearchProspectedOrganizations @WhichOrganizationsCarryTheseTags
Fonctionnalité: Rechercher mes organisations par tags
  En tant que prospecteur
  Je veux retrouver les organisations qui portent tous les tags que je choisis
  Afin de les voir en liste ou sur la carte

  Contexte:
    Soit le géocodeur connaît les communes :
      | lieu       | commune |
      | Strasbourg | 67482   |
      | Toulouse   | 31555   |
    Et l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et l'organisation "Globex" appartient à "SOLEAN IT", taguée "#SOFTWARE_VENDOR"
    Et l'organisation "Initech" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits

  Scénario: Un seul tag, les organisations les plus récentes d'abord
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM"
    Alors la liste affiche :
      | nom     |
      | Initech |
      | ACME    |

  Scénario: Des tags choisis laissent de côté le texte cherché
    Quand je cherche "globex" parmi mes organisations taguées "#IT_SERVICES_FIRM"
    Alors la liste affiche :
      | nom     |
      | Initech |
      | ACME    |

  Scénario: Plusieurs tags, tous portés
    Soit "ACME" est tagué "#PHP"
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM #PHP"
    Alors la liste affiche :
      | nom  |
      | ACME |

  Scénario: Un tag géographique compte comme ceux posés à la main
    Soit "ACME" est située à Strasbourg
    Et "Initech" est située à Toulouse
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM #67"
    Alors la liste affiche :
      | nom  |
      | ACME |

  Scénario: Aucune organisation ne porte tous les tags
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM #SOFTWARE_VENDOR"
    Alors 0 organisation est trouvée

  Scénario: Les organisations d'un autre compte ne sortent jamais
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Umbrella" appartient à "Concurrent", taguée "#IT_SERVICES_FIRM"
    Et les tags calculés ont été reconstruits
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM"
    Alors la liste affiche :
      | nom     |
      | Initech |
      | ACME    |

  Scénario: Les organisations trouvées viennent par tranches, toutes comptées
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM" par tranches de 1
    Alors la liste affiche :
      | nom     |
      | Initech |
    Et 2 organisations sont trouvées
    Et il y a une suite
    Quand je demande la suite des organisations taguées
    Alors la liste affiche :
      | nom  |
      | ACME |
    Et il n'y a pas de suite

  Scénario: Une organisation que je ne prospecte plus n'est plus trouvée, avant même que ses tags soient oubliés
    Soit les réactions aux gestes n'ont pas encore suivi
    Quand j'arrête de prospecter "ACME"
    Et je cherche mes organisations taguées "#IT_SERVICES_FIRM"
    Alors la liste affiche :
      | nom     |
      | Initech |
    Et 1 organisation est trouvée

  Scénario: Une organisation que je ne prospecte plus ne laisse pas de tranche vide
    Soit les réactions aux gestes n'ont pas encore suivi
    Quand j'arrête de prospecter "Initech"
    Et je cherche mes organisations taguées "#IT_SERVICES_FIRM" par tranches de 1
    Alors la liste affiche :
      | nom  |
      | ACME |
    Et 1 organisation est trouvée
    Et il n'y a pas de suite

  Scénario: Une organisation que je ne prospecte plus n'est plus comptée dans un autre ordre
    Soit les réactions aux gestes n'ont pas encore suivi
    Et le suivi des organisations est recalculé
    Quand j'arrête de prospecter "ACME"
    Et je cherche mes organisations taguées "#IT_SERVICES_FIRM" du dernier échange le plus ancien au plus récent
    Alors la liste affiche :
      | nom     |
      | Initech |
    Et 1 organisation est trouvée

  Scénario: Chaque organisation taguée donne où j'en suis avec elle
    Soit le contact "Nicolas Bonnet" de "ACME"
    Et le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 16/11/2026 à 9h00
    Et j'ai planifié une visio avec "Nicolas Bonnet" le 29/11/2026 à 18h45
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM"
    Alors la liste affiche :
      | nom     | dernier échange              | prochain échange          | statut           |
      | Initech |                              |                           | Jamais contactée |
      | ACME    | LinkedIn du 16/11/2026 09:00 | Visio du 29/11/2026 18:45 | Contactée        |

  Scénario: Les statuts filtrent les organisations taguées, toutes comptées
    Soit l'organisation "Umbrella" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et le contact "Nicolas Bonnet" de "ACME"
    Et le contact "Ada Lovelace" de "Globex"
    Et le suivi des organisations est recalculé
    Et les tags calculés ont été reconstruits
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 16/11/2026 à 9h00
    Et j'ai noté un message LinkedIn envoyé à "Ada Lovelace" le 16/11/2026 à 9h00
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM" « Contactée »
    Alors la liste affiche :
      | nom  | statut    |
      | ACME | Contactée |
    Et 1 organisation est trouvée

  Scénario: Sans prochaine étape s'applique aux organisations taguées
    Soit le suivi des organisations est recalculé
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté à faire pour "Initech" "Préparer la proposition" pour le 25/11/2026
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM" sans prochaine étape
    Alors la liste affiche :
      | nom  |
      | ACME |
    Et 1 organisation est trouvée

  Scénario: L'ordre du dernier échange s'applique aux organisations taguées
    Soit l'organisation "Umbrella" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et le contact "Nicolas Bonnet" de "ACME"
    Et le contact "Ada Lovelace" de "Initech"
    Et le suivi des organisations est recalculé
    Et les tags calculés ont été reconstruits
    Et nous sommes le 17/11/2026 à 10h00
    Et j'ai noté un message LinkedIn envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai noté un message LinkedIn envoyé à "Ada Lovelace" le 16/11/2026 à 9h00
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM" du dernier échange le plus ancien au plus récent
    Alors la liste affiche :
      | nom      |
      | Umbrella |
      | ACME     |
      | Initech  |

  Scénario: Le tag choisi est écrit comme un tag
    Quand je cherche mes organisations taguées "it_services_firm"
    Alors 2 organisations sont trouvées

  Scénario: On choisit de 1 à 5 tags
    Quand je cherche mes organisations taguées "#IT_SERVICES_FIRM #PHP #CLIENT #DECISION_MAKER #HR #TECH"
    Alors c'est refusé : "Choose from 1 to 5 tags"
