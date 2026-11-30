# language: fr
@SearchOrganizationsByTags @SumUpOrganizations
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
    Et l'organisation "ACME" appartient à "SOLEAN IT", taguée "#ESN"
    Et l'organisation "Globex" appartient à "SOLEAN IT", taguée "#EDITEUR"
    Et l'organisation "Initech" appartient à "SOLEAN IT", taguée "#ESN"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits

  Scénario: Un seul tag, les organisations les plus récentes d'abord
    Quand je cherche mes organisations taguées "#ESN"
    Alors la liste affiche :
      | nom     |
      | Initech |
      | ACME    |

  Scénario: Plusieurs tags, tous portés
    Soit "ACME" est tagué "#PHP"
    Quand je cherche mes organisations taguées "#ESN #PHP"
    Alors la liste affiche :
      | nom  |
      | ACME |

  Scénario: Un tag géographique compte comme ceux posés à la main
    Soit "ACME" est située à Strasbourg
    Et "Initech" est située à Toulouse
    Quand je cherche mes organisations taguées "#ESN #67"
    Alors la liste affiche :
      | nom  |
      | ACME |

  Scénario: Aucune organisation ne porte tous les tags
    Quand je cherche mes organisations taguées "#ESN #EDITEUR"
    Alors 0 organisation est trouvée

  Scénario: Les organisations d'un autre compte ne sortent jamais
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Umbrella" appartient à "Concurrent", taguée "#ESN"
    Et les tags calculés ont été reconstruits
    Quand je cherche mes organisations taguées "#ESN"
    Alors la liste affiche :
      | nom     |
      | Initech |
      | ACME    |

  Scénario: Les organisations trouvées viennent par tranches, toutes comptées
    Quand je cherche mes organisations taguées "#ESN" par tranches de 1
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
    Et je cherche mes organisations taguées "#ESN"
    Alors la liste affiche :
      | nom     |
      | Initech |
    Et 1 organisation est trouvée

  Scénario: Le tag choisi est écrit comme un tag
    Quand je cherche mes organisations taguées "esn"
    Alors 2 organisations sont trouvées

  Scénario: Seules mes organisations sont résumées pour la liste
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Umbrella" appartient à "Concurrent", taguée "#ESN"
    Quand je résume les organisations "ACME" et "Umbrella"
    Alors la liste affiche :
      | nom  |
      | ACME |

  Scénario: On choisit de 1 à 5 tags
    Quand je cherche mes organisations taguées "#ESN #PHP #CLIENT #DECIDEUR #RH #TECH"
    Alors c'est refusé : "Choose from 1 to 5 tags"
