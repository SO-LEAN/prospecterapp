# language: fr
@TransferContact
Fonctionnalité: Transférer un contact à un collègue
  En tant que prospecteur
  Je veux transférer un contact que je détiens à un collègue de mon compte
  Afin qu'il le suive à ma place, quand il le suit mieux que moi ou quand je change de secteur

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et nous sommes le 18/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace Hopper" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/11/2026 à 14h00

  Scénario: Le membre transfère un de ses contacts
    Quand je transfère "Ada Lovelace" à "Grace Hopper"
    Alors "Grace Hopper" détient "Ada Lovelace"
    Et je ne détiens plus "Ada Lovelace"

  Scénario: On ne transfère pas le contact d'un autre
    Soit je suis connecté en tant qu'un autre prospecteur de "SOLEAN IT"
    Quand je transfère "Ada Lovelace" à "Grace Hopper"
    Alors le transfert est refusé, pour la raison "contactToAttachOfAnother"
    Et "Grace Hopper" ne détient pas "Ada Lovelace"

  Scénario: On ne transfère qu'à un membre du compte
    Soit l'organisation "INITECH" qui utilise Prospecter
    Et "Bill Lumbergh" est membre de "INITECH" avec le droit aux données personnelles
    Quand je transfère "Ada Lovelace" à "Bill Lumbergh"
    Alors le transfert est refusé, pour la raison "notAColleague"
    Et le refus nomme le membre "Bill Lumbergh"
    Et "Bill Lumbergh" ne détient pas "Ada Lovelace"

  Scénario: Un contact rattaché appartient à tout le compte : il ne se transfère pas
    Soit l'organisation "ACME" appartient à "SOLEAN IT"
    Et je rattache le contact "Ada Lovelace" à "ACME"
    Quand je transfère "Ada Lovelace" à "Grace Hopper"
    Alors le transfert est refusé, pour la raison "notAContactToAttach"
    Et le refus nomme le contact "Ada Lovelace"
