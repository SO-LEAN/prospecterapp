# language: fr
@PutTags @SearchContactsByTags
Fonctionnalité: Mes organisations et mes contacts portent le tag de leur statut de prospection
  En tant que prospecteur
  Je veux retrouver mes organisations et mes contacts selon où j'en suis avec eux
  Sans avoir à le saisir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "Safran" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits

  Plan du scénario: Un tag de statut ne se pose pas à la main
    Quand je tague "Safran" avec "<tag>"
    Alors c'est refusé : "The tag <tag> is set automatically"

    Exemples:
      | tag              |
      | #NEVER_CONTACTED |
      | #CONTACTED       |
      | #IN_CONVERSATION |
      | #CUSTOMER        |

  Scénario: Sans échange, un contact porte le tag des contacts jamais contactés
    Quand je cherche mes contacts tagués "#NEVER_CONTACTED"
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
