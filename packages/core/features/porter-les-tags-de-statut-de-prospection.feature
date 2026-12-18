# language: fr
@PutTags @SearchContactsByTags @SearchProspectedOrganizations @RecordProspectingStatus @ConsultSuggestedTags @RebuildTags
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
    Et nous sommes le 16/11/2026 à 10h00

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

  Scénario: Un échange tenu met le contact sous le tag des contacts en conversation
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand je cherche mes contacts tagués "#IN_CONVERSATION"
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
    Quand je cherche mes contacts tagués "#NEVER_CONTACTED"
    Alors la liste des contacts est vide

  Scénario: Une organisation cliente porte le tag des clients
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Quand je cherche mes organisations taguées "#CUSTOMER"
    Alors la liste affiche :
      | nom    |
      | Safran |
    Quand je cherche mes organisations taguées "#NEVER_CONTACTED"
    Alors 0 organisation est trouvée

  Scénario: Une organisation qu'on arrête de prospecter emporte son statut et celui de ses contacts effacés
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand j'arrête de prospecter "Safran"
    Alors aucun statut n'est gardé pour "Safran" ni pour "Nicolas Bonnet"

  Scénario: Un contact effacé emporte son statut
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Quand j'efface la fiche de "Nicolas Bonnet"
    Alors aucun statut n'est gardé pour "Nicolas Bonnet"

  Scénario: Les tags de statut se reconstruisent
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 15/11/2026 à 9h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran"
    Et j'ai gagné "Audit SI 2027"
    Et les tags calculés de "SOLEAN IT" ont été perdus
    Quand les tags calculés sont reconstruits
    Et je cherche mes contacts tagués "#IN_CONVERSATION"
    Alors la liste des contacts affiche :
      | prénom  | nom    |
      | Nicolas | Bonnet |
    Quand je cherche mes organisations taguées "#CUSTOMER"
    Alors la liste affiche :
      | nom    |
      | Safran |

  Scénario: Les tags de statut sont proposés avec les autres tags automatiques, pour chercher
    Alors les tags automatiques proposés de mon compte sont "#EMAIL #PHONE #SMS #LINKEDIN #NEVER_CONTACTED #CONTACTED #IN_CONVERSATION"
    Et les tags automatiques proposés pour chercher mes organisations sont "#NEVER_CONTACTED #CONTACTED #IN_CONVERSATION #CUSTOMER"
