# language: fr
@SearchProspectedOrganizations @TrackFollowUp
Fonctionnalité: La température d'une organisation et d'un contact
  En tant que prospecteur
  Je veux voir où la relation est chaude et où elle refroidit
  Sans avoir à la saisir

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran"
    Et nous sommes le 01/12/2026 à 10h00

  Plan du scénario: La température d'une organisation suit son dernier échange tenu
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le <date> à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température   |
      | Safran | <température> |

    Exemples:
      | date       | température |
      | 25/11/2026 | orange      |
      | 10/11/2026 | jaune       |
      | 15/09/2026 | bleu clair  |
      | 02/06/2026 | bleu foncé  |

  Scénario: Sans échange tenu, une organisation est grise
    Soit j'ai noté un e-mail envoyé à "Nicolas Bonnet" le 30/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | gris        |

  Scénario: L'organisation prend la température de son contact le plus chaud
    Soit le contact "Julie Martin" de "Safran"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 02/06/2026 à 9h00
    Et j'ai noté un e-mail reçu de "Julie Martin" le 25/11/2026 à 9h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | orange      |

  Scénario: Elle refroidit avec le temps, sans nouveau fait
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 25/11/2026 à 9h00
    Et nous sommes le 20/12/2026 à 10h00
    Quand je liste mes organisations
    Alors la liste affiche :
      | nom    | température |
      | Safran | jaune       |
