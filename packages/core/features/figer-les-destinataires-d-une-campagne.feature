# language: fr
@FreezeCampaign @AddRecipient @AddRecipientsByTags @RemoveRecipient
Fonctionnalité: Figer les destinataires d'une campagne
  En tant que prospecteur
  Je veux figer la liste des destinataires quand la recherche d'une campagne me convient
  Afin qu'elle ne suive plus les tags, puis d'y retirer ou d'y ajouter des contacts à la main

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et l'organisation "Globex" appartient à "SOLEAN IT", taguée "#SOFTWARE_VENDOR"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Alan Turing" de "Globex" a l'adresse e-mail "alan@globex.test"
    Et le contact "Grace Hopper" de "Globex"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits
    Et la campagne "Relance" en brouillon, canal "E-mail", tags "#IT_SERVICES_FIRM"

  Scénario: Je fige la liste
    Quand je fige la campagne "Relance"
    Alors elle est figée
    Et ses destinataires sont "Ada Lovelace", à traiter

  Scénario: Le gel écarte les contacts à rattacher, quel que soit leur détenteur
    Soit "Margaret Hamilton" (margaret@exemple.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et "Edsger Dijkstra" est un contact à rattacher d'un autre membre, d'adresse "edsger@exemple.test"
    Et "Margaret Hamilton" est tagué "#IT_SERVICES_FIRM"
    Et "Edsger Dijkstra" est tagué "#IT_SERVICES_FIRM"
    Et les tags calculés ont été reconstruits
    Quand je fige la campagne "Relance"
    Alors ses destinataires sont "Ada Lovelace", à traiter

  Scénario: Figée, la liste ne suit plus les tags
    Soit la campagne "Relance" est figée
    Quand je tague "Globex" avec "#IT_SERVICES_FIRM"
    Alors ses destinataires sont toujours "Ada Lovelace"

  Scénario: Figée, la recherche ne change plus
    Soit la campagne "Relance" est figée
    Quand je change ses tags en "#SOFTWARE_VENDOR"
    Alors c'est refusé : "A frozen campaign's search can no longer change"

  Scénario: Figée, son nom et son message changent encore
    Soit la campagne "Relance" est figée
    Quand je la renomme "Relance de l'hiver" et change son message
    Alors la campagne "Relance de l'hiver" est enregistrée ainsi

  Scénario: J'ajoute les résultats d'une autre recherche, sans doublon
    Soit la campagne "Relance" est figée
    Quand j'y ajoute les contacts tagués "#EMAIL"
    Alors ses destinataires sont "Ada Lovelace" et "Alan Turing"

  Scénario: Ajouter les contacts de tags écarte les contacts à rattacher
    Soit la campagne "Relance" est figée
    Et "Margaret Hamilton" (margaret@exemple.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et "Margaret Hamilton" est tagué "#SOFTWARE_VENDOR"
    Et les tags calculés ont été reconstruits
    Quand j'y ajoute les contacts tagués "#SOFTWARE_VENDOR"
    Alors ses destinataires sont "Ada Lovelace" et "Alan Turing"

  Scénario: Ajouter les contacts de tags enregistre ces tags et les seuls contacts ajoutés
    Soit nous sommes le 16/11/2026 à 17h00
    Et la campagne "Relance" est figée
    Quand j'y ajoute les contacts tagués "#SOFTWARE_VENDOR"
    Alors les événements publiés comprennent :
      | événement             | compte    | membre | tags     | personnes   | moment             |
      | RecipientsAddedByTags | SOLEAN IT | moi    | #SOFTWARE_VENDOR | Alan Turing | 16/11/2026 à 17h00 |

  Scénario: J'ajoute un contact choisi
    Soit la campagne "Relance" est figée
    Quand j'y ajoute "Alan Turing"
    Alors "Alan Turing" est un destinataire

  Scénario: Ajouter un contact choisi enregistre son ajout
    Soit nous sommes le 16/11/2026 à 17h00
    Et la campagne "Relance" est figée
    Quand j'y ajoute "Alan Turing"
    Alors les événements publiés comprennent :
      | événement      | compte    | membre | personne    | moment             |
      | RecipientAdded | SOLEAN IT | moi    | Alan Turing | 16/11/2026 à 17h00 |

  Scénario: Un contact sans le moyen du canal n'est pas ajouté
    Soit la campagne "Relance" est figée
    Quand j'y ajoute "Grace Hopper"
    Alors c'est refusé : "Grace Hopper cannot be reached by email"

  Scénario: Un contact à rattacher n'est pas ajouté, quel que soit son détenteur
    Soit la campagne "Relance" est figée
    Et "Margaret Hamilton" (margaret@exemple.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et les tags calculés ont été reconstruits
    Quand j'y ajoute "Margaret Hamilton"
    Alors c'est refusé : "Margaret Hamilton waits to be attached: attach them to an organization before adding them to a campaign"
    Et le refus nomme le contact à rattacher "Margaret Hamilton"

  Scénario: Je retire un destinataire
    Soit la campagne "Relance" est figée avec "Ada Lovelace" et "Alan Turing"
    Quand j'en retire "Alan Turing"
    Alors ses destinataires sont "Ada Lovelace"

  Scénario: Retirer un destinataire enregistre son retrait
    Soit nous sommes le 16/11/2026 à 17h00
    Et la campagne "Relance" est figée avec "Ada Lovelace" et "Alan Turing"
    Quand j'en retire "Alan Turing"
    Alors les événements publiés comprennent :
      | événement        | compte    | membre | personne    | moment             |
      | RecipientRemoved | SOLEAN IT | moi    | Alan Turing | 16/11/2026 à 17h00 |

  Scénario: On ne retire pas le dernier destinataire
    Soit la campagne "Relance" est figée
    Quand j'en retire "Ada Lovelace"
    Alors c'est refusé : "A campaign needs at least one recipient"

  Scénario: On ne fige pas une liste vide
    Soit la campagne "Vide" en brouillon ne cible personne
    Quand je fige la campagne "Vide"
    Alors c'est refusé : "A campaign needs at least one recipient"

  Scénario: Un contact effacé quitte une campagne figée
    Soit la campagne "Relance" est figée avec "Ada Lovelace" et "Alan Turing"
    Quand j'efface le contact "Alan Turing"
    Alors ses destinataires sont "Ada Lovelace"

  Scénario: Une campagne figée se supprime encore
    Soit la campagne "Relance" est figée
    Quand je supprime la campagne "Relance"
    Alors je n'ai plus de campagne

  Scénario: Figée, elle dit les destinataires comptés
    Soit la campagne "Relance" est figée avec "Ada Lovelace" et "Alan Turing"
    Quand je liste les campagnes
    Alors les campagnes listées sont :
      | nom     | canal  | statut | contactés | ciblés |
      | Relance | E-mail | figée  | 0         | 2      |
