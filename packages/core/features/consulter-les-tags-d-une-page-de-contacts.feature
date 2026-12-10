# language: fr
@ConsultTagsOfContacts
Fonctionnalité: Les tags d'une page de contacts
  En tant que prospecteur
  Je veux lire d'un coup les tags des contacts d'une page
  Afin que ma liste de contacts s'affiche même quand l'index de recherche est en retard

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et le contact "Grace Hopper" de "ACME"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits

  Scénario: Je lis d'un coup les tags de plusieurs contacts
    Soit "ACME" est tagué "#ESN"
    Et "Ada Lovelace" est tagué "#CLIENT"
    Et je change les coordonnées de "Grace Hopper" :
      | e-mail | grace@acme.test |
    Quand je consulte les tags de mes contacts :
      | Ada Lovelace |
      | Grace Hopper |
    Alors je vois les tags de mes contacts :
      | contact      | siens   | hérités | automatiques |
      | Ada Lovelace | #CLIENT | #ESN    |              |
      | Grace Hopper |         | #ESN    | #EMAIL       |

  Scénario: Je lis lesquels de mes contacts sont à rattacher
    Soit "Margaret Hamilton" (margaret@exemple.test) a pris une visio avec moi le 20/11/2026 à 14h00
    Et les tags calculés ont été reconstruits
    Quand je consulte les tags de mes contacts :
      | Ada Lovelace      |
      | Margaret Hamilton |
    Alors parmi eux, seule "Margaret Hamilton" est à rattacher

  Scénario: Un contact que l'index liste encore est laissé de côté
    Soit "Ada Lovelace" est tagué "#CLIENT"
    Et "Grace Hopper" est tagué "#DECIDEUR"
    Et j'ai effacé le contact "Grace Hopper"
    Quand je consulte les tags de mes contacts :
      | Grace Hopper |
      | Ada Lovelace |
    Alors je vois les tags de mes contacts :
      | contact      | siens   | hérités | automatiques |
      | Ada Lovelace | #CLIENT |         |              |

  Scénario: Le contact d'un autre compte ne me donne pas ses tags
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Quand je consulte les tags de mes contacts :
      | Linus Torvalds |
    Alors je ne vois les tags d'aucun contact
