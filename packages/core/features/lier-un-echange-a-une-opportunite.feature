# language: fr
@LinkExchangeToOpportunity @UnlinkExchangeFromOpportunity @LinkExchangeToItsOnlyOpenOpportunity @UnlinkErasedExchange
Fonctionnalité: Lier un échange à une opportunité
  En tant que prospecteur
  Je veux retrouver dans la frise d'une opportunité les échanges qui l'ont fait avancer

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00

  Scénario: Je lie un échange à l'une des opportunités ouvertes
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Quand je lie l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Alors la frise de "TMA 2027" montre l'échange avec "Nicolas Bonnet"
    Et la frise de "Audit SI 2027" ne montre aucun échange
    Et le lien de l'échange avec "Nicolas Bonnet" à "TMA 2027" est publié, par moi

  Scénario: Je lie un échange d'une autre organisation, c'est refusé
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Julie Martin" de "Kiabi SAS"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Julie Martin"
    Quand je lie l'échange avec "Julie Martin" à "Audit SI 2027"
    Alors c'est refusé : "The exchange is not kept for an organization the opportunity involves"
    Et le refus nomme l'échange avec "Julie Martin", d'une autre organisation
    Et la frise de "Audit SI 2027" ne montre aucun échange

  Scénario: Je lie un échange inconnu, il est introuvable
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand je lie un échange inconnu à "Audit SI 2027"
    Alors c'est introuvable, pour la raison "unknownExchange"

  Scénario: Je lie un échange avec le client final
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Quand je lie l'échange avec "Nicolas Bonnet" à "Mission PLM"
    Alors la frise de "Mission PLM" montre l'échange avec "Nicolas Bonnet"

  Scénario: Je lie un échange à plusieurs opportunités
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Quand je lie l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et je lie l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Alors la frise de "Audit SI 2027" montre l'échange avec "Nicolas Bonnet"
    Et la frise de "TMA 2027" montre l'échange avec "Nicolas Bonnet"

  Scénario: Je lie un échange déjà lié, rien n'est publié
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Quand je lie l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Alors la frise de "TMA 2027" montre l'échange avec "Nicolas Bonnet"
    Et le lien de l'échange avec "Nicolas Bonnet" à "TMA 2027" est publié, par moi

  Scénario: Je délie un échange
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Quand je délie l'échange avec "Nicolas Bonnet" de "Audit SI 2027"
    Alors la frise de "Audit SI 2027" ne montre aucun échange
    Et la frise de "TMA 2027" montre l'échange avec "Nicolas Bonnet"
    Et le retrait de l'échange avec "Nicolas Bonnet" de "Audit SI 2027" est publié, par moi

  Scénario: Avec une seule opportunité ouverte, l'échange noté s'y lie tout seul
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "Audit SI 2027" montre l'échange avec "Nicolas Bonnet"
    Et le lien de l'échange avec "Nicolas Bonnet" à "Audit SI 2027" est publié, par personne

  Scénario: La création d'un échange déjà lié tout seul, publiée de nouveau, ne le lie pas une seconde fois
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet"
    Quand la création de l'échange avec "Nicolas Bonnet" est publiée de nouveau
    Alors la frise de "Audit SI 2027" montre l'échange avec "Nicolas Bonnet"
    Et le lien de l'échange avec "Nicolas Bonnet" à "Audit SI 2027" est publié, par personne
    Et la révision de "Audit SI 2027" n'a pas changé

  Scénario: Avec une seule opportunité ouverte, l'échange planifié s'y lie tout seul
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Quand je planifie un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Alors la frise de "Audit SI 2027" montre l'échange avec "Nicolas Bonnet"

  Scénario: Avec plusieurs opportunités ouvertes, l'échange ne se lie à aucune tout seul
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "Audit SI 2027" ne montre aucun échange
    Et la frise de "TMA 2027" ne montre aucun échange

  Scénario: Une opportunité close ne reçoit plus d'échange tout seul
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai perdu "Audit SI 2027" pour la raison "Prix"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "Audit SI 2027" ne montre aucun échange

  Scénario: Une opportunité close ne compte pas, l'échange se lie tout seul à la seule ouverte
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai perdu "Audit SI 2027" pour la raison "Prix"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "TMA 2027" montre l'échange avec "Nicolas Bonnet"

  Scénario: L'échange avec un contact de plusieurs organisations se lie tout seul à leur seule opportunité ouverte
    Soit l'organisation "Kiabi SAS" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA" est aussi contact de "Kiabi SAS"
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Kiabi SAS"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "Audit SI 2027" montre l'échange avec "Nicolas Bonnet"

  Scénario: L'échange avec le client final se lie tout seul à sa seule opportunité ouverte
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Safran SA"
    Quand je note un appel envoyé à "Nicolas Bonnet"
    Alors la frise de "Mission PLM" montre l'échange avec "Nicolas Bonnet"

  Scénario: Un échange effacé quitte la frise de ses opportunités
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et j'ai planifié un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "TMA 2027"
    Quand je supprime cet échange
    Alors la frise de "Audit SI 2027" ne montre aucun échange
    Et la frise de "TMA 2027" ne montre aucun échange
    Et le retrait de cet échange de "Audit SI 2027" et "TMA 2027" est publié, par personne

  Scénario: L'effacement d'un échange qu'une opportunité ne montre plus ne la change pas
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et je délie l'échange avec "Nicolas Bonnet" de "Audit SI 2027"
    Quand l'effacement de cet échange atteint "Audit SI 2027" après le retrait
    Alors la révision de "Audit SI 2027" n'a pas changé

  Scénario: L'effacement d'un échange ne change pas une opportunité effacée entre-temps
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Et j'ai lié l'échange avec "Nicolas Bonnet" à "Audit SI 2027"
    Et j'efface l'opportunité "Audit SI 2027"
    Quand l'effacement de cet échange atteint "Audit SI 2027" après son effacement
    Alors ce n'est pas refusé
    Et aucun événement « ExchangeUnlinked » n'est publié

  Scénario: La création d'un échange effacé entre-temps ne le lie à rien
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Et je supprime cet échange
    Quand la création de cet échange est publiée de nouveau
    Alors aucune réaction aux faits de cet échange n'a échoué
    Et la frise de "Audit SI 2027" ne montre aucun échange

  Scénario: Un échange délié ne se relie pas tout seul quand il change
    Soit j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA"
    Et j'ai planifié un appel avec "Nicolas Bonnet" le 15/12/2026 à 14h00
    Et je délie l'échange avec "Nicolas Bonnet" de "Audit SI 2027"
    Quand je corrige le texte de cet échange en "Rappeler lundi"
    Alors la frise de "Audit SI 2027" ne montre aucun échange
