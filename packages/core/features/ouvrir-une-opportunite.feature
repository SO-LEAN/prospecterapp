# language: fr
@OpenOpportunity
Fonctionnalité: Ouvrir une opportunité d'affaire
  En tant que prospecteur
  Je veux déclarer une affaire possible avec une organisation
  Afin de suivre mes affaires, et non seulement mes organisations

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00

  Scénario: Ouvrir une opportunité depuis la fiche d'une organisation
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA"
    Alors "Audit SI 2027" est ouverte, à l'étape "Découverte"
    Et son ouverture est publiée

  Scénario: Ouvrir une opportunité depuis un échange
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet"
    Quand j'ouvre l'opportunité "Audit SI 2027" depuis l'échange avec "Nicolas Bonnet"
    Alors "Audit SI 2027" est avec "Safran SA"
    Et l'interlocuteur de "Audit SI 2027" est "Nicolas Bonnet"
    Et "Audit SI 2027" reste liée à l'échange avec "Nicolas Bonnet"

  Scénario: Un échange qu'aucune organisation ne garde ne peut ouvrir une opportunité
    Soit "Ada Lovelace" (ada@acme.fr) a pris une visio avec moi le 20/12/2026 à 14h00
    Quand j'ouvre l'opportunité "Audit SI 2027" depuis l'échange avec "Ada Lovelace"
    Alors c'est refusé : "An exchange no organization keeps cannot open an opportunity"
    Et le refus nomme l'échange avec "Ada Lovelace"
    Et "Audit SI 2027" n'existe pas

  Scénario: Une opportunité sans organisation ni échange est refusée
    Quand j'ouvre l'opportunité "Audit SI 2027" sans organisation
    Alors c'est refusé : "An opportunity deals with an organization, or is opened from an exchange"
    Et le refus porte sur le champ "organizationId", pour la raison "opportunityWithoutOrganization"
    Et "Audit SI 2027" n'existe pas

  Scénario: Une opportunité sans nom est refusée
    Quand j'ouvre l'opportunité "  " avec "Safran SA"
    Alors c'est refusé : "An opportunity needs a name"
    Et le refus porte sur le champ "name", pour la raison "opportunityWithoutName"

  Scénario: Un échange inconnu est introuvable
    Quand j'ouvre l'opportunité "Audit SI 2027" depuis un échange inconnu
    Alors c'est introuvable, pour la raison "unknownExchange"
    Et "Audit SI 2027" n'existe pas

  Scénario: Plusieurs opportunités pour une organisation
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand j'ouvre l'opportunité "TMA 2027" avec "Safran SA"
    Alors "Safran SA" a 2 opportunités ouvertes

  Scénario: Ouvrir une opportunité avec un interlocuteur
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Nicolas Bonnet"
    Alors l'interlocuteur de "Audit SI 2027" est "Nicolas Bonnet"

  Scénario: Un interlocuteur qui n'est pas un contact de l'organisation est refusé
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Julie Martin" de "Kiabi SAS"
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Julie Martin"
    Alors c'est refusé : "The interlocutor is not a contact of the organization the opportunity deals with"
    Et le refus nomme l'interlocuteur "Julie Martin"
    Et "Audit SI 2027" n'existe pas

  Scénario: Ce qu'elle porte de facultatif
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Safran SA", un TJM de 650 €, un démarrage le "04/01/2027" et une durée de 60 jours
    Alors "Audit SI 2027" a un TJM de 650 €, démarre le "04/01/2027" pour 60 jours
    Et son montant estimé est de 39 000 €

  Scénario: Via une ESN, avec un client final
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Quand j'ouvre l'opportunité "Mission PLM" avec "Alten", pour le client final "Airbus SAS"
    Alors "Mission PLM" est avec "Alten", pour "Airbus SAS"

  Scénario: Un client final d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Airbus SAS" appartient à "Concurrent"
    Quand j'ouvre l'opportunité "Mission PLM" avec "Safran SA", pour le client final "Airbus SAS"
    Alors c'est introuvable, pour la raison "unknownOrganization"
    Et "Mission PLM" n'existe pas

  Scénario: Une organisation d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Kiabi SAS" appartient à "Concurrent"
    Quand j'ouvre l'opportunité "Audit SI 2027" avec "Kiabi SAS"
    Alors c'est introuvable, pour la raison "unknownOrganization"
    Et "Audit SI 2027" n'existe pas
