# language: fr
@HandOverContactToAttach
Fonctionnalité: Passer à l'administrateur les contacts à rattacher d'un membre retiré
  En tant qu'administrateur d'un compte
  Je veux reprendre les contacts à rattacher d'un membre que je retire
  Afin que personne n'attende un membre qui ne se connecte plus

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et nous sommes le 18/11/2026 à 10h00

  Scénario: Les contacts à rattacher d'un membre retiré reviennent à l'administrateur qui le retire
    Soit je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors "Michel" détient "Ada Lovelace" à rattacher
    Et "Ada Lovelace" est un contact à rattacher, effacée le 20/12/2026 sans rattachement

  Scénario: Un contact à rattacher qu'un autre membre détient entre-temps reste à ce membre
    Soit "Grace" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Quand le contact à rattacher "Ada Lovelace" de "Grace", retiré par "Michel", lui revient
    Alors "Alan" détient "Ada Lovelace" à rattacher

  Scénario: Un contact rattaché entre-temps n'est plus à reprendre
    Soit je suis connecté en tant que "Alan"
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00
    Et "Ada Lovelace" a été rattachée entre-temps
    Quand le contact à rattacher "Ada Lovelace" de "Alan", retiré par "Michel", lui revient
    Alors "Ada Lovelace" n'est plus à rattacher
