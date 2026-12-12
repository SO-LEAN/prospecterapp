# language: fr
@ConsultOpportunities
Fonctionnalité: Les opportunités d'une organisation et d'un contact
  En tant que prospecteur
  Je veux voir les affaires d'une organisation ou d'un contact, closes comprises
  Afin de savoir ce que j'ai déjà traité avec eux

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Nicolas Bonnet"
    Et nous sommes le 11/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 12/12/2026 à 10h00
    Et j'ai gagné "Audit SI 2027"

  Scénario: Celles d'une organisation, closes comprises
    Quand je consulte les opportunités de l'organisation "Safran SA"
    Alors je vois les opportunités "TMA 2027, Audit SI 2027"

  Scénario: Celles d'un contact
    Quand je consulte les opportunités du contact "Nicolas Bonnet"
    Alors je vois les opportunités "Audit SI 2027"
    Et dans la liste, "Audit SI 2027" ne vient d'aucune autre organisation

  Scénario: Le client final voit aussi celles qu'une ESN lui apporte
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Quand je consulte les opportunités de l'organisation "Safran SA"
    Alors je vois les opportunités "Mission PLM, TMA 2027, Audit SI 2027"
    Et dans la liste, "Mission PLM" vient de "Alten"
    Et dans la liste, "TMA 2027" ne vient d'aucune autre organisation

  Scénario: Elles montrent le nom que leurs organisations portent aujourd'hui
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Et je révise l'identité de "Alten" :
      | raison sociale | Alten Group |
    Quand je consulte les opportunités de l'organisation "Safran SA"
    Alors dans la liste, "Mission PLM" vient de "Alten", désormais nommée "Alten Group"

  Scénario: Elles montrent le nom que leur client final porte aujourd'hui
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Et je révise l'identité de "Safran SA" :
      | raison sociale | Safran Group |
    Quand je consulte les opportunités de l'organisation "Alten"
    Alors dans la liste, le client final de "Mission PLM" s'appelle "Safran Group"

  Scénario: Les opportunités d'un contact d'un autre compte sont introuvables
    Soit l'organisation "ACME" qui utilise Prospecter
    Quand un prospecteur de "ACME" consulte les opportunités du contact "Nicolas Bonnet"
    Alors c'est introuvable, pour la raison "unknownContact"

  Scénario: Chacune donne sa frise, et l'échange d'où elle vient
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et j'ouvre l'opportunité "Mission PLM" depuis l'échange avec "Nicolas Bonnet"
    Quand je consulte les opportunités de l'organisation "Safran SA"
    Alors dans la liste, la frise de "Audit SI 2027" montre :
      | étape      | depuis             |
      | Découverte | 10/12/2026 à 10h00 |
      | Gagnée     | 12/12/2026 à 10h00 |
    Et dans la liste, "Mission PLM" vient de l'échange avec "Nicolas Bonnet"

  Scénario: Les ouvertes de la dernière ouverte à la première, puis les closes de la dernière close à la première
    Soit nous sommes le 09/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Refonte e-commerce" avec "Safran SA"
    Et nous sommes le 13/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Safran SA"
    Et j'ai perdu "Refonte e-commerce" pour la raison "Prix"
    Quand je consulte les opportunités de l'organisation "Safran SA"
    Alors je vois les opportunités "Mission PLM, TMA 2027, Refonte e-commerce, Audit SI 2027"
