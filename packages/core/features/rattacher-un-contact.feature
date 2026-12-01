# language: fr
@AddContact @AttachContactToAttach @KeepExchangesOfAttachedContact @KeepToDosOfAttachedContact
Fonctionnalité: Rattacher un contact existant à une organisation
  En tant que prospecteur
  Je veux rattacher une personne que je prospecte déjà à une autre organisation où elle travaille
  Afin de savoir à qui m'adresser dans cette organisation aussi

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et l'organisation "Groupe ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "Groupe ACME" a l'adresse e-mail "ada@acme.test"

  Scénario: Une personne devient le contact d'une seconde organisation
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je rattache le contact "Ada Lovelace" à "ACME"
    Alors les contacts de "ACME" sont :
      | Ada Lovelace |
    Et les contacts de "Groupe ACME" sont :
      | Ada Lovelace |

  Scénario: Un contact déjà rattaché ne l'est pas deux fois
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je rattache le contact "Ada Lovelace" à "Groupe ACME"
    Alors c'est refusé : "This person is already a contact of the organization"

  Scénario: Le contact d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech" a l'adresse e-mail "linus@kernel.test"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand je rattache le contact "Linus Torvalds" à "ACME"
    Alors c'est introuvable

  Scénario: Je rattache un contact à rattacher, ses échanges et ses actions à faire la suivent
    Soit nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace Hopper" (grace@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et j'ai noté à faire pour "Grace Hopper" "Envoyer la proposition" pour le 25/11/2026
    Quand je rattache le contact "Grace Hopper" à "ACME"
    Alors les contacts de "ACME" sont :
      | Grace Hopper |
    Et la visio avec "Grace Hopper" est gardée pour "ACME"
    Et elle est dans les actions à faire de "ACME"
    Et "Grace Hopper" n'est plus à rattacher
    Et les événements publiés comprennent :
      | événement       | compte    | membre | moment             |
      | ExchangeKeptFor | SOLEAN IT | moi    | 18/11/2026 à 10h00 |
      | ToDoKeptFor     | SOLEAN IT | moi    | 18/11/2026 à 10h00 |

  Scénario: Les actions à faire d'un contact déjà rattaché restent à son organisation
    Soit nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté à faire pour "Ada Lovelace" "Envoyer la proposition" pour le 25/11/2026
    Quand je rattache le contact "Ada Lovelace" à "ACME"
    Alors elle est dans les actions à faire de "Groupe ACME"

  Scénario: La réaction au rattachement garde un échange à la fois pour l'organisation
    Soit nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace Hopper" (grace@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et j'ai noté 2 échanges avec "Grace Hopper"
    Quand la réaction au rattachement à "ACME" garde son premier échange noté
    Alors son premier échange noté est gardé pour "ACME"
    Et son second échange noté n'est gardé pour aucune organisation

  Scénario: La réaction au rattachement laisse un échange déjà gardé pour une organisation
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté 2 échanges avec "Ada Lovelace"
    Quand la réaction au rattachement à "ACME" garde son premier échange noté
    Alors son premier échange noté est gardé pour "Groupe ACME"

  Scénario: La réaction au rattachement ne fait rien pour un échange effacé depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction au rattachement à "ACME" garde un échange effacé depuis
    Alors la réaction aboutit

  Scénario: La réaction au rattachement garde une action à faire à la fois pour l'organisation
    Soit nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace Hopper" (grace@acme.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et j'ai noté à faire pour "Grace Hopper" "Envoyer la proposition" pour le 25/11/2026
    Et j'ai noté à faire pour "Grace Hopper" "Relancer" pour le 27/11/2026
    Quand la réaction au rattachement à "ACME" garde l'action à faire "Envoyer la proposition"
    Alors les actions à faire de "ACME" sont :
      | texte                  |
      | Envoyer la proposition |

  Scénario: La réaction au rattachement laisse une action à faire déjà gardée pour une organisation
    Soit nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté à faire pour "Ada Lovelace" "Envoyer mon CV" pour le 25/11/2026
    Quand la réaction au rattachement à "ACME" garde l'action à faire "Envoyer mon CV"
    Alors "ACME" n'a plus d'action à faire

  Scénario: La réaction au rattachement ne fait rien pour une action à faire effacée depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction au rattachement à "ACME" garde une action à faire effacée depuis
    Alors la réaction aboutit
