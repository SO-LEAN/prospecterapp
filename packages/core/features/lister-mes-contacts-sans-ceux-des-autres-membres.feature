# language: fr
@ArrangeContacts
Fonctionnalité: Lister mes contacts sans ceux que détient un autre membre
  En tant que prospecteur
  Je veux masquer les contacts à rattacher que détient un autre membre
  Afin de ne voir que les contacts que je peux traiter

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Grace Hopper" de "ACME" a l'adresse e-mail "grace@navy.test"
    Et le contact "Alan Turing" de "ACME"
    Et l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech" a l'adresse e-mail "linus@kernel.test"

  Scénario: Je masque les contacts à rattacher que détient un autre membre, que je ne pourrais pas traiter
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je liste mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Alan   | Turing   |
      | Grace  | Hopper   |
      | Ada    | Lovelace |

  Scénario: Quand je masque les contacts des autres membres, je garde ceux que je détiens
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Quand je liste mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Edsger | Dijkstra |
      | Alan   | Turing   |
      | Grace  | Hopper   |
      | Ada    | Lovelace |

  Scénario: Je cherche dans mes contacts sans ceux des autres membres
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Ada Byron" (ada.byron@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je cherche "Ada" dans mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Ada    | Lovelace |

  Scénario: Une tranche dont je masque des contacts se complète des suivants
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je liste mes contacts par tranches de 2 sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom    |
      | Alan   | Turing |
      | Grace  | Hopper |
    Quand je demande la tranche suivante
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Ada    | Lovelace |
    Et c'est la dernière tranche

  Scénario: Une tranche dont je masque un contact garde ceux qu'elle a lus et se complète des suivants
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je liste mes contacts par tranches de 3 sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Alan   | Turing   |
      | Grace  | Hopper   |
      | Ada    | Lovelace |
    Et c'est la dernière tranche

  Scénario: Un contact à rattacher que je transfère m'est masqué
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Barbara Liskov" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Quand je transfère "Edsger Dijkstra" à "Barbara Liskov"
    Et je liste mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Alan   | Turing   |
      | Grace  | Hopper   |
      | Ada    | Lovelace |

  Scénario: Un contact à rattacher que je rattache n'est plus masqué aux autres membres
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Quand je rattache le contact "Edsger Dijkstra" à "ACME"
    Et je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Et je liste mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Edsger | Dijkstra |
      | Alan   | Turing   |
      | Grace  | Hopper   |
      | Ada    | Lovelace |

  Scénario: Le recalcul du suivi range un contact à rattacher au moment où il a été enregistré
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Edsger Dijkstra" (edsger@acme.test) attend que je le rattache, enregistré avant que la liste des contacts les range
    Et 5 minutes ont passé
    Et le contact "Barbara Liskov" de "ACME"
    Et 5 minutes ont passé
    Quand le suivi des contacts est recalculé
    Et je liste mes contacts sans ceux des autres membres
    Alors la liste des contacts affiche :
      | prénom  | nom      |
      | Barbara | Liskov   |
      | Edsger  | Dijkstra |
      | Alan    | Turing   |
      | Grace   | Hopper   |
      | Ada     | Lovelace |
