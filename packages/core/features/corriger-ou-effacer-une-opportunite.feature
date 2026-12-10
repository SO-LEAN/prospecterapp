# language: fr
@ReviseOpportunity @EraseOpportunity
Fonctionnalité: Corriger ou effacer une opportunité
  En tant que prospecteur
  Je veux corriger ce que j'ai mal saisi d'une affaire, ou l'effacer
  Afin que mon pipeline dise vrai

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30

  Scénario: Corriger son TJM et ses dates
    Quand je corrige l'opportunité "Audit SI 2027" avec un TJM de 700 €, un démarrage le "05/01/2027" et une durée de 40 jours
    Alors "Audit SI 2027" a un TJM de 700 €, démarre le "05/01/2027" pour 40 jours
    Et les événements publiés comprennent :
      | événement          | compte    | membre | moment             |
      | OpportunityRevised | SOLEAN IT | moi    | 14/12/2026 à 16h30 |

  Scénario: La renommer
    Quand je renomme l'opportunité "Audit SI 2027" en "Audit SI 2028"
    Alors l'opportunité "Audit SI 2027" s'appelle "Audit SI 2028"

  Scénario: Corrigée, elle prend le nom que l'organisation porte aujourd'hui
    Soit je révise l'identité de "Safran SA" :
      | raison sociale | Safran Group |
    Quand je renomme l'opportunité "Audit SI 2027" en "Audit SI 2028"
    Alors l'organisation de "Audit SI 2027" s'appelle désormais "Safran Group"

  Scénario: Corrigée avec son client final, elle prend aussi le nom que l'organisation porte aujourd'hui
    Soit l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Safran SA", pour le client final "Airbus SAS"
    Et je révise l'identité de "Safran SA" :
      | raison sociale | Safran Group |
    Quand je renomme l'opportunité "Mission PLM" en "Mission PLM 2027"
    Alors l'organisation de "Mission PLM" s'appelle désormais "Safran Group"

  Scénario: Un nom vide est refusé
    Quand je renomme l'opportunité "Audit SI 2027" en " "
    Alors c'est refusé : "An opportunity needs a name"
    Et le refus porte sur le champ "name", pour la raison "opportunityWithoutName"
    Et l'opportunité "Audit SI 2027" s'appelle "Audit SI 2027"

  Scénario: Lui donner un interlocuteur
    Quand je donne à l'opportunité "Audit SI 2027" l'interlocuteur "Nicolas Bonnet"
    Alors l'interlocuteur de "Audit SI 2027" est "Nicolas Bonnet"

  Scénario: Un interlocuteur d'une autre organisation est refusé
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Julie Martin" de "Kiabi SAS"
    Quand je donne à l'opportunité "Audit SI 2027" l'interlocuteur "Julie Martin"
    Alors c'est refusé : "The interlocutor is not a contact of the organization the opportunity deals with"
    Et le refus nomme l'interlocuteur "Julie Martin"

  Scénario: Un interlocuteur qui a quitté l'organisation reste, tant qu'on ne le change pas
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Julie Martin" de "Kiabi SAS" est aussi contact de "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA" et le contact "Julie Martin"
    Et je retire le contact "Julie Martin" de "Safran SA"
    Quand je renomme l'opportunité "TMA 2027" en "TMA 2028"
    Alors l'opportunité "TMA 2027" s'appelle "TMA 2028"
    Et l'interlocuteur de "TMA 2027" est "Julie Martin"

  Scénario: Lui donner un client final
    Soit l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Quand je donne à l'opportunité "Audit SI 2027" le client final "Airbus SAS"
    Alors "Audit SI 2027" est avec "Safran SA", pour "Airbus SAS"

  Scénario: Un client final d'un autre compte est introuvable
    Soit l'organisation "ACME" qui utilise Prospecter
    Et l'organisation "Airbus SAS" appartient à "ACME"
    Quand je donne à l'opportunité "Audit SI 2027" le client final "Airbus SAS"
    Alors c'est introuvable, pour la raison "unknownOrganization"

  Scénario: Une opportunité close se corrige encore
    Soit j'ai gagné "Audit SI 2027"
    Quand je renomme l'opportunité "Audit SI 2027" en "Audit SI 2028"
    Alors l'opportunité "Audit SI 2027" s'appelle "Audit SI 2028"

  Scénario: L'effacer, après une erreur de saisie
    Quand j'efface l'opportunité "Audit SI 2027"
    Alors "Audit SI 2027" n'existe pas
    Et les événements publiés comprennent :
      | événement          | compte    | membre | moment             |
      | OpportunityErased  | SOLEAN IT | moi    | 14/12/2026 à 16h30 |

  Scénario: Une opportunité close s'efface aussi
    Soit j'ai perdu "Audit SI 2027" pour la raison "Prix"
    Quand j'efface l'opportunité "Audit SI 2027"
    Alors "Audit SI 2027" n'existe pas

  Scénario: Une opportunité d'un autre compte est introuvable
    Soit l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" efface l'opportunité "Audit SI 2027"
    Alors c'est introuvable, pour la raison "unknownOpportunity"
    Et "Audit SI 2027" est ouverte, à l'étape "Découverte"
