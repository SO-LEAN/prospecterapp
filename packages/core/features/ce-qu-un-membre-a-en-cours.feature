# language: fr
@ConsultWorkInProgress
Fonctionnalité: Ce qu'un membre a en cours
  En tant qu'administrateur d'un compte
  Je veux savoir ce qu'un membre a encore en cours avant de le retirer
  Afin de le reprendre ou de le prévenir avant qu'il ne parte

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et nous sommes le 18/11/2026 à 10h00

  Scénario: Les échanges qu'un membre a encore planifiés, rendez-vous réservés compris
    Soit je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je planifie un appel avec "Ada Lovelace" le 25/11/2026 à 9h00
    Et je suis connecté en tant que "Michel"
    Quand je regarde ce que "Alan" a en cours
    Alors "Alan" a 2 échanges planifiés à venir et 0 action à faire

  Scénario: Les actions qu'un membre a encore à faire, pas celles déjà faites
    Soit je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et j'ai noté à faire pour "Ada Lovelace" "Envoyer la proposition" pour le 25/11/2026
    Et j'ai noté à faire pour "Ada Lovelace" "Rappeler" pour le 26/11/2026
    Et je l'ai cochée
    Et je suis connecté en tant que "Michel"
    Quand je regarde ce que "Alan" a en cours
    Alors "Alan" a 1 échange planifié à venir et 1 action à faire

  Scénario: Un échange passé ne compte plus
    Soit je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et nous sommes le 21/11/2026 à 10h00
    Et je suis connecté en tant que "Michel"
    Quand je regarde ce que "Alan" a en cours
    Alors "Alan" a 0 échange planifié à venir et 0 action à faire

  Scénario: Un membre d'un autre compte n'a rien en cours pour moi
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et j'ai noté à faire pour "Ada Lovelace" "Envoyer la proposition" pour le 25/11/2026
    Et je suis connecté en tant que "Grace"
    Quand je regarde ce que "Alan" a en cours
    Alors "Alan" a 0 échange planifié à venir et 0 action à faire
