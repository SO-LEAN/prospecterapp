# language: fr
@PlanExchange @PlanOrganizationExchange @ViewOverlappingExchanges @ProposeMeetingPlace @ViewUpcomingExchanges
@ViewOrganizationUpcomingExchanges
Fonctionnalité: Planifier un échange
  En tant que prospecteur
  Je veux planifier un appel, un rendez-vous ou une visio avec un contact, ou avec l'organisation elle-même
  Afin de savoir à tout moment ce qui est prévu avec qui

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" au "12 rue de la Paix, 75002 Paris" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et nous sommes le 13/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: L'échange planifié apparaît dans les échanges à venir du contact
    Quand je planifie une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Alors les échanges à venir de "Ada Lovelace" sont, du plus proche au plus lointain :
      | moment           | canal | durée  | statut  |
      | 17/11/2026 14:00 | Visio | 30 min | À venir |
    Et cet échange n'est pas dans ses échanges passés

  Scénario: Les échanges à venir se lisent du plus proche au plus lointain, les échanges passés à la suite
    Soit j'ai noté un appel envoyé à "Ada Lovelace" le 12/11/2026 à 9h00
    Et j'ai planifié un rendez-vous avec "Ada Lovelace" le 20/11/2026 à 9h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 14/11/2026 à 9h00
    Alors les échanges à venir de "Ada Lovelace" sont, du plus proche au plus lointain :
      | moment           | canal       | statut  |
      | 14/11/2026 09:00 | Appel       | À venir |
      | 20/11/2026 09:00 | Rendez-vous | À venir |
    Et la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | moment           | canal | statut |
      | 12/11/2026 09:00 | Appel | Fait   |

  Scénario: La durée d'un échange planifié est de 30 minutes par défaut
    Quand je planifie un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00 pour 1 heure
    Alors il dure de 14h00 à 15h00

  Scénario: Un échange planifié dure de 5 minutes à 8 heures
    Quand je planifie un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 9h00 pour 9 heures
    Alors c'est refusé : "A planned exchange must last from 5 minutes to 8 hours"

  Scénario: Un échange planifié est dans le futur
    Quand je planifie un appel avec "Ada Lovelace" le 12/11/2026 à 9h00
    Alors c'est refusé : "A planned exchange must be in the future"

  Scénario: Seuls un appel, un rendez-vous ou une visio se planifient
    Quand je planifie un SMS avec "Ada Lovelace" le 17/11/2026 à 9h00
    Alors c'est refusé : "Only a call, a meeting or a video call can be planned"

  Scénario: Un message Malt ne se planifie pas
    Quand je planifie un message Malt avec "Ada Lovelace" le 17/11/2026 à 9h00
    Alors c'est refusé : "Only a call, a meeting or a video call can be planned"

  Scénario: Le lieu d'un rendez-vous est proposé à l'adresse de l'organisation du contact
    Quand je commence à planifier un rendez-vous avec "Ada Lovelace"
    Alors le lieu proposé est "12 rue de la Paix, 75002 Paris"

  Scénario: Sans adresse de son organisation, aucun lieu n'est proposé
    Soit l'organisation "Globex" appartient à "SOLEAN IT"
    Et le contact "Grace Hopper" de "Globex"
    Quand je commence à planifier un rendez-vous avec "Grace Hopper"
    Alors aucun lieu n'est proposé

  Plan du scénario: Une adresse qui n'a que sa <partie> donne le lieu
    Soit l'organisation "Globex" appartient à "SOLEAN IT" avec :
      | <partie> | <valeur> |
    Et le contact "Grace Hopper" de "Globex"
    Quand je commence à planifier un rendez-vous avec "Grace Hopper"
    Alors le lieu proposé est "<valeur>"

    Exemples:
      | partie      | valeur            |
      | rue         | 3 place Bellecour |
      | code postal | 69002             |
      | ville       | Lyon              |

  Scénario: Le lieu proposé garde le pays de l'adresse
    Soit l'organisation "Globex" appartient à "SOLEAN IT" avec :
      | ville | Lyon |
      | pays  | FR   |
    Et le contact "Grace Hopper" de "Globex"
    Quand je commence à planifier un rendez-vous avec "Grace Hopper"
    Alors le lieu proposé est "Lyon, FR"

  Scénario: Le lieu est l'adresse de la première organisation du contact qui en a une
    Soit l'organisation "Globex" appartient à "SOLEAN IT"
    Et l'organisation "Initech" au "3 place Bellecour, 69002 Lyon" appartient à "SOLEAN IT"
    Et le contact "Grace Hopper" de "Globex" est aussi contact de "Initech"
    Quand je commence à planifier un rendez-vous avec "Grace Hopper"
    Alors le lieu proposé est "3 place Bellecour, 69002 Lyon"

  Scénario: Aucun lieu n'est proposé pour une personne qui n'est pas un contact du compte
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je commence à planifier un rendez-vous avec "Linus Torvalds"
    Alors c'est introuvable, pour la raison "unknownContact"

  Scénario: Un rendez-vous a son lieu
    Quand je planifie un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00 au lieu "Café de Flore"
    Alors le détail du rendez-vous propose l'itinéraire vers "Café de Flore"

  Scénario: Une visio a son lien
    Quand je planifie une visio avec "Ada Lovelace" le 17/11/2026 à 14h00 au lien "https://meet.google.com/abc-defg-hij"
    Alors le détail de la visio propose de la rejoindre à "https://meet.google.com/abc-defg-hij"
    Et les échanges à venir de "Ada Lovelace" proposent de la rejoindre à "https://meet.google.com/abc-defg-hij"

  Scénario: Le lien d'une visio est une adresse web
    Quand je planifie une visio avec "Ada Lovelace" le 17/11/2026 à 14h00 au lien "réunion de mardi"
    Alors c'est refusé : "A video call link must be a web address"

  Scénario: Seul un rendez-vous a un lieu
    Quand je planifie un appel avec "Ada Lovelace" le 17/11/2026 à 14h00 au lieu "Café de Flore"
    Alors c'est refusé : "Only a meeting can have a place"

  Scénario: Seule une visio a un lien
    Quand je planifie un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00 au lien "https://meet.google.com/abc-defg-hij"
    Alors c'est refusé : "Only a video call can have a link"

  Scénario: L'échange planifié est à moi
    Quand je planifie un appel avec "Ada Lovelace" le 17/11/2026 à 9h00
    Alors j'en suis le titulaire

  Scénario: L'échange planifié est gardé pour les organisations du contact
    Soit l'organisation "Groupe ACME" appartient à "SOLEAN IT"
    Et "Ada Lovelace" est un contact de "Groupe ACME"
    Quand je planifie un appel avec "Ada Lovelace" le 17/11/2026 à 9h00
    Alors l'échange est gardé pour "ACME" et "Groupe ACME"
    Et il est dans les échanges à venir de "Groupe ACME"

  Scénario: Je planifie depuis la fiche d'une organisation, avec elle-même
    Quand je planifie un rendez-vous avec "ACME" le 17/11/2026 à 9h00
    Alors il est dans les échanges à venir de "ACME"

  Scénario: Je planifie depuis la fiche d'une organisation, avec un de ses contacts
    Quand je planifie depuis "ACME" une visio avec "Ada Lovelace" le 17/11/2026 à 9h00
    Alors il est dans les échanges à venir de "Ada Lovelace"

  Scénario: Sans le droit aux données personnelles, je planifie avec un contact ou avec l'organisation elle-même
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand je planifie un appel avec "Ada Lovelace" le 17/11/2026 à 9h00
    Et je planifie un rendez-vous avec "ACME" le 18/11/2026 à 9h00
    Alors les échanges à venir de "ACME" sont, du plus proche au plus lointain :
      | moment           | interlocuteur | canal       | statut  |
      | 17/11/2026 09:00 | Ada Lovelace  | Appel       | À venir |
      | 18/11/2026 09:00 | ACME          | Rendez-vous | À venir |

  Scénario: Je vois mes échanges planifiés qui chevauchent un créneau
    Soit le contact "Grace Hopper" de "ACME"
    Et j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et j'ai planifié un appel avec "Grace Hopper" le 17/11/2026 à 15h00
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h15 pour 30 minutes
    Alors je vois ces échanges qui le chevauchent :
      | interlocuteur | canal       | de               | à                |
      | Ada Lovelace  | Rendez-vous | 17/11/2026 14:00 | 17/11/2026 14:30 |

  Scénario: Ce qui chevauche un créneau nomme un contact et ses organisations, ou l'organisation elle-même
    Soit j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et j'ai planifié un appel avec "ACME" le 17/11/2026 à 14h15
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h15 pour 30 minutes
    Alors je vois ces échanges qui le chevauchent :
      | canal       | montré avec  | ses organisations |
      | Rendez-vous | Ada Lovelace | ACME              |
      | Appel       | ACME         |                   |

  Scénario: Ce qui chevauche un créneau ne montre que les organisations que je prospecte encore
    Soit l'organisation "Globex" appartient à "SOLEAN IT"
    Et j'ai planifié un rendez-vous avec "Globex" le 17/11/2026 à 14h00
    Et j'ai planifié un appel avec "ACME" le 17/11/2026 à 14h15
    Et les réactions aux gestes n'ont pas encore suivi
    Quand j'arrête de prospecter "Globex"
    Et je regarde ce qui chevauche le 17/11/2026 à 14h15 pour 30 minutes
    Alors je vois ces échanges qui le chevauchent :
      | canal | montré avec |
      | Appel | ACME        |

  Scénario: Un créneau sans durée dure une demi-heure
    Soit j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h20
    Et j'ai planifié un appel avec "ACME" le 17/11/2026 à 14h30
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h00
    Alors je vois ces échanges qui le chevauchent :
      | canal       | de               |
      | Rendez-vous | 17/11/2026 14:20 |

  Scénario: Un échange fini plus tôt dans la journée ne chevauche pas le créneau
    Soit j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 13h00
    Et j'ai planifié un appel avec "ACME" le 17/11/2026 à 14h15
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h15 pour 30 minutes
    Alors je vois ces échanges qui le chevauchent :
      | canal | montré avec |
      | Appel | ACME        |

  Scénario: Un échange qui finit quand le créneau commence ne le chevauche pas
    Soit j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h30 pour 30 minutes
    Alors rien ne le chevauche

  Scénario: Les échanges planifiés par un collègue ne chevauchent pas les miens
    Soit "Michel" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et "Michel" a planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00
    Quand je regarde ce qui chevauche le 17/11/2026 à 14h00 pour 30 minutes
    Alors rien ne le chevauche

  Scénario: Un échange planifié se lit comme les autres, sans le droit aux données personnelles aussi
    Soit j'ai planifié un rendez-vous avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Alors les échanges à venir de "Ada Lovelace" sont, du plus proche au plus lointain :
      | interlocuteur | canal       | statut  |
      | Ada Lovelace  | Rendez-vous | À venir |

  Scénario: Depuis les échanges à venir du contact, son titulaire déplace ou annule l'échange
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Alors dans les échanges à venir de "Ada Lovelace", je peux sur cet échange :
      | corriger le texte           |
      | corriger le lieu ou le lien |
      | supprimer l'échange         |
      | joindre un fichier          |
      | retirer une pièce jointe    |
      | déplacer                    |
      | annuler                     |

  Scénario: Depuis les échanges à venir du contact, un collègue ne traite pas l'échange
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Alors dans les échanges à venir de "Ada Lovelace", je peux sur cet échange :
      | corriger le texte           |
      | corriger le lieu ou le lien |
      | supprimer l'échange         |
      | joindre un fichier          |
      | retirer une pièce jointe    |

  Scénario: Depuis les échanges à venir de l'organisation, son titulaire déplace ou annule l'échange
    Soit j'ai planifié une visio avec "Ada Lovelace" le 17/11/2026 à 14h00
    Alors dans les échanges à venir de "ACME", je peux sur cet échange :
      | corriger le texte           |
      | corriger le lieu ou le lien |
      | supprimer l'échange         |
      | joindre un fichier          |
      | retirer une pièce jointe    |
      | déplacer                    |
      | annuler                     |
