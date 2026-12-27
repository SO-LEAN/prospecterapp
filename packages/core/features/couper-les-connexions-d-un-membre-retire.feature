# language: fr
@DisconnectTheRemovedMember
Fonctionnalité: Couper les connexions d'un membre retiré
  En tant qu'administrateur d'un compte
  Je veux que les connexions d'un membre que je retire soient coupées
  Afin que Prospecter ne lise plus sa boîte ni n'écrive plus dans son agenda

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" avec le droit aux données personnelles

  Scénario: La connexion Google d'un membre retiré est coupée, et son accès révoqué chez Google
    Soit je suis connecté en tant que "Alan"
    Et mon compte Google est connecté
    Et je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors "Alan" n'a pas de connexion Google
    Et l'accès est révoqué chez Google

  Scénario: Un membre sans connexion est retiré sans que rien n'échoue
    Soit je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors aucune réaction au retrait n'échoue

  Scénario: La coupure demandée de nouveau ne change rien à une connexion déjà coupée
    Soit je suis connecté en tant que "Alan"
    Et mon compte Google est connecté
    Et je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand la coupure de la connexion Google de "Alan" est demandée de nouveau
    Alors la coupure n'échoue pas
    Et "Alan" n'a pas de connexion Google
