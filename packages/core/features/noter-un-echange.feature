# language: fr
@LogExchange @LogOrganizationExchange @ViewTimeline @ViewTimelineIntents
Fonctionnalité: Noter un échange avec un contact
  En tant que prospecteur
  Je veux noter chaque appel, SMS, e-mail, message LinkedIn ou Malt, ou rendez-vous avec un contact
  Afin de retrouver dans sa timeline tout ce que nous nous sommes dit

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et l'organisation "Groupe ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et nous sommes le 18/10/2026 à 19h00

  Scénario: L'échange noté apparaît en tête de la timeline du contact
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 10/10/2026 à 9h00
    Quand je note un échange avec "Ada Lovelace" :
      | canal  | LinkedIn                           |
      | sens   | reçu                               |
      | moment | 15/10/2026 14:30                   |
      | texte  | Intéressée par une mission en mars |
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | moment           | canal    | sens   | texte                              | signalé |
      | 15/10/2026 14:30 | LinkedIn | reçu   | Intéressée par une mission en mars | non     |
      | 10/10/2026 09:00 | Appel    | envoyé |                                    | non     |

  Scénario: Une visio passée se note comme les autres échanges
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un échange avec "Ada Lovelace" :
      | canal  | Visio            |
      | sens   | envoyé           |
      | moment | 15/10/2026 14:30 |
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | moment           | canal | statut | durée |
      | 15/10/2026 14:30 | Visio | Fait   |       |

  Scénario: Un message Malt se note comme les autres échanges
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un échange avec "Ada Lovelace" :
      | canal  | Malt                           |
      | sens   | reçu                           |
      | moment | 15/10/2026 14:30               |
      | texte  | Proposition de mission en mars |
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | moment           | canal | sens | texte                          | statut |
      | 15/10/2026 14:30 | Malt  | reçu | Proposition de mission en mars | Fait   |

  Scénario: Un message Malt se note aussi avec l'organisation elle-même
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un message Malt envoyé à "ACME" elle-même le 15/10/2026 à 14h30
    Alors la timeline de "ACME" est, du plus récent au plus ancien :
      | canal | sens   |
      | Malt  | envoyé |

  Scénario: Un échange noté après coup prend sa place dans la timeline
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté un SMS reçu de "Ada Lovelace" le 15/10/2026 à 14h30
    Quand je note un appel envoyé à "Ada Lovelace" le 10/10/2026 à 9h00
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | moment           | canal | sens   | texte |
      | 15/10/2026 14:30 | SMS   | reçu   |       |
      | 10/10/2026 09:00 | Appel | envoyé |       |

  Scénario: Un appel peut ne pas avoir abouti
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un appel reçu de "Ada Lovelace" qui n'a pas abouti
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | canal | sens | statut |
      | Appel | reçu | Manqué |

  Scénario: Un rendez-vous peut ne pas avoir eu lieu
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un rendez-vous envoyé à "Ada Lovelace" qui n'a pas abouti
    Alors la timeline de "Ada Lovelace" est, du plus récent au plus ancien :
      | canal       | statut |
      | Rendez-vous | Manqué |

  Scénario: Seuls un appel, un rendez-vous ou une visio sont manqués
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un SMS envoyé à "Ada Lovelace" qui n'a pas abouti
    Alors c'est refusé : "Only a call, a meeting or a video call can be missed"

  Scénario: Un message Malt n'est jamais manqué
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un message Malt reçu de "Ada Lovelace" qui n'a pas abouti
    Alors c'est refusé : "Only a call, a meeting or a video call can be missed"

  Scénario: Un échange n'est jamais dans le futur
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et nous sommes le 18/10/2026 à 19h00
    Quand je note un e-mail reçu de "Ada Lovelace" le 19/10/2026 à 9h00
    Alors c'est refusé : "A logged exchange cannot be in the future"

  Scénario: L'échange est gardé pour les organisations dont le contact fait partie quand je le note
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Ada Lovelace" est un contact de "Groupe ACME"
    Quand je note un SMS reçu de "Ada Lovelace"
    Alors l'échange est gardé pour "ACME" et "Groupe ACME"

  Scénario: Une organisation qu'on arrête de prospecter emporte ses échanges
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le contact "Grace Hopper" de "ACME" est aussi contact de "Groupe ACME"
    Et j'ai noté un appel avec "Grace Hopper", gardé pour "ACME" et "Groupe ACME"
    Et j'ai noté un SMS avec "Ada Lovelace", gardé pour "ACME" seulement
    Quand j'arrête de prospecter "ACME"
    Alors l'échange avec "Ada Lovelace" n'existe plus
    Et l'appel avec "Grace Hopper" est toujours dans sa timeline, gardé pour "Groupe ACME"

  Scénario: La timeline se lit par tranches
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté 30 échanges avec "Ada Lovelace"
    Quand je consulte la timeline de "Ada Lovelace"
    Alors je vois les 20 plus récents
    Et je peux lire la suite après le dernier
    Et je peux sur la timeline :
      | consulter la timeline |
      | noter un échange      |
      | planifier un échange  |

  Scénario: Depuis la timeline du contact, son titulaire marque fait ou manqué l'échange dont l'heure est venue
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai planifié une visio avec "Ada Lovelace" le 19/10/2026 à 9h00
    Et nous sommes le 19/10/2026 à 10h00
    Alors dans la timeline de "Ada Lovelace", je peux sur cet échange :
      | corriger le texte           |
      | corriger le lieu ou le lien |
      | supprimer l'échange         |
      | joindre un fichier          |
      | retirer une pièce jointe    |
      | marquer fait                |
      | marquer manqué              |
      | déplacer                    |
      | annuler                     |

  Scénario: La fiche d'un contact mène à sa timeline
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je regarde ce que je peux faire de la timeline de "Ada Lovelace"
    Alors je peux sur la timeline :
      | consulter la timeline |
      | noter un échange      |
      | planifier un échange  |

  Scénario: Sans le droit aux données personnelles, je lis la timeline, le nom de l'interlocuteur, le texte signalé
    Soit "Michel" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et le contact "Grace Hopper" de "ACME"
    Et "Michel" a noté le 15/10/2026 à 09h05 un appel reçu de "Grace Hopper" à 09h00 : "Grace rappellera lundi"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand je consulte la timeline de "Grace Hopper"
    Alors la timeline de "Grace Hopper" est, du plus récent au plus ancien :
      | interlocuteur | canal | texte                  | signalé |
      | Grace Hopper  | Appel | Grace rappellera lundi | oui     |

  Scénario: Le contact d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je note un SMS reçu de "Linus Torvalds"
    Alors c'est introuvable

  Scénario: Une personne qui n'est pas un contact du compte n'a pas de timeline à consulter
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je regarde ce que je peux faire de la timeline de "Linus Torvalds"
    Alors je ne peux rien sur la timeline

  Scénario: La timeline d'une personne qui n'est pas un contact du compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je consulte la timeline de "Linus Torvalds"
    Alors c'est introuvable, pour la raison "unknownContact"

  Scénario: Les échanges à venir d'une personne qui n'est pas un contact du compte sont introuvables
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je consulte les échanges à venir de "Linus Torvalds"
    Alors c'est introuvable, pour la raison "unknownContact"

  Scénario: La timeline d'un contact à rattacher d'un autre compte est introuvable
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace Hopper" (grace@initech.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et l'organisation "Concurrent" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "Concurrent"
    Quand je consulte la timeline de "Grace Hopper"
    Alors c'est introuvable, pour la raison "unknownContact"
