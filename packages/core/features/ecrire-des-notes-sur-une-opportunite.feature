# language: fr
@ReviseOpportunity
Fonctionnalité: Écrire des notes sur une opportunité
  En tant que prospecteur
  Je veux écrire des notes libres sur une affaire
  Afin de garder son contexte, même après l'arrêt de la prospection de son organisation

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Refonte du SI" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30

  Scénario: Une opportunité n'a pas de notes à son ouverture
    Alors l'opportunité "Refonte du SI" n'a pas de notes

  Scénario: J'écris des notes sur une opportunité ouverte
    Quand je révise les notes de l'opportunité "Refonte du SI" en "Chez ACME, appel d'offres en mars"
    Alors l'opportunité "Refonte du SI" a pour notes "Chez ACME, appel d'offres en mars"

  Scénario: J'écris des notes sur une opportunité close
    Soit j'ai perdu "Refonte du SI" pour la raison "Prix"
    Quand je révise les notes de l'opportunité "Refonte du SI" en "Perdue face à un concurrent moins cher"
    Alors l'opportunité "Refonte du SI" a pour notes "Perdue face à un concurrent moins cher"

  Plan du scénario: Des notes vides ne sont pas des notes
    Soit j'ai révisé les notes de l'opportunité "Refonte du SI" en "Chez ACME"
    Quand je révise les notes de l'opportunité "Refonte du SI" en <notes>
    Alors l'opportunité "Refonte du SI" n'a pas de notes

    Exemples:
      | notes |
      | ""    |
      | "   " |

  Scénario: Les notes restent après l'arrêt de la prospection
    Soit j'ai révisé les notes de l'opportunité "Refonte du SI" en "Chez ACME"
    Quand j'arrête de prospecter "Safran SA"
    Alors l'opportunité "Refonte du SI" a pour notes "Chez ACME"
    Et "Refonte du SI" est perdue pour la raison "Projet abandonné", sans commentaire
