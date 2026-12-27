# language: fr
@LoseOpportunityOfUnprospectedOrganization @ForgetInterlocutorOfForgottenContact
Fonctionnalité: Les opportunités d'une organisation qu'on ne prospecte plus
  En tant que prospecteur
  Je veux garder mes affaires quand j'arrête de prospecter une organisation
  Afin que mon historique reste juste

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 10/12/2026 à 10h00
    Et j'ai ouvert l'opportunité "Audit SI 2027" avec "Safran SA" et le contact "Nicolas Bonnet"
    Et j'ai gagné "Audit SI 2027"
    Et j'ai ouvert l'opportunité "TMA 2027" avec "Safran SA"
    Et nous sommes le 14/12/2026 à 16h30

  Scénario: Arrêter la prospection garde les opportunités, et perd celles qui sont ouvertes
    Quand j'arrête de prospecter "Safran SA"
    Alors "Audit SI 2027" est gagnée, depuis l'étape "Découverte"
    Et "TMA 2027" est perdue pour la raison "Projet abandonné", sans commentaire
    Et les événements publiés comprennent :
      | événement       | compte    | membre   | moment             |
      | OpportunityLost | SOLEAN IT | personne | 14/12/2026 à 16h30 |
    Et l'événement « OpportunityLost » n'est publié qu'une fois
    Et la fin de la prospection n'échoue pour aucune opportunité

  Scénario: On n'ouvre plus d'opportunité avec une organisation qu'on ne prospecte plus
    Soit j'arrête de prospecter "Safran SA"
    Quand j'ouvre l'opportunité "Audit SI 2028" avec "Safran SA"
    Alors c'est introuvable, pour la raison "unknownOrganization"

  Scénario: On n'ouvre plus d'opportunité avec une organisation qu'on ne prospecte plus, même pour un client final qu'on prospecte
    Soit l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Et j'arrête de prospecter "Safran SA"
    Quand j'ouvre l'opportunité "Mission PLM" avec "Safran SA", pour le client final "Airbus SAS"
    Alors c'est introuvable, pour la raison "unknownOrganization"

  Scénario: Une opportunité dont on ne prospecte plus l'organisation se corrige encore
    Soit j'arrête de prospecter "Safran SA"
    Quand je renomme l'opportunité "Audit SI 2027" en "Audit SI 2027 (lot 1)"
    Alors l'opportunité "Audit SI 2027" s'appelle "Audit SI 2027 (lot 1)"
    Et "Audit SI 2027" est avec "Safran SA"
    Et "Audit SI 2027" n'a plus d'interlocuteur

  Scénario: Le client final qu'on ne prospecte plus laisse l'opportunité ouverte
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Airbus SAS"
    Quand j'arrête de prospecter "Airbus SAS"
    Alors "Mission PLM" est ouverte, à l'étape "Découverte"
    Et "Mission PLM" est avec "Alten", pour "Airbus SAS"

  Scénario: Une opportunité garde son client final qu'on ne prospecte plus, même corrigée
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Airbus SAS"
    Et j'arrête de prospecter "Airbus SAS"
    Quand je renomme l'opportunité "Mission PLM" en "Mission PLM 2027"
    Alors l'opportunité "Mission PLM" s'appelle "Mission PLM 2027"
    Et "Mission PLM" est avec "Alten", pour "Airbus SAS"

  Scénario: Un nouveau client final doit être une organisation qu'on prospecte
    Soit l'organisation "Alten" appartient à "SOLEAN IT"
    Et l'organisation "Airbus SAS" appartient à "SOLEAN IT"
    Et j'ai ouvert l'opportunité "Mission PLM" avec "Alten", pour le client final "Airbus SAS"
    Et j'arrête de prospecter "Airbus SAS"
    Et l'organisation "ACME" qui utilise Prospecter
    Et l'organisation "Boeing" appartient à "ACME"
    Quand je donne à l'opportunité "Mission PLM" le client final "Boeing"
    Alors c'est introuvable, pour la raison "unknownOrganization"
    Et "Mission PLM" est avec "Alten", pour "Airbus SAS"

  Scénario: La fin de la prospection, publiée de nouveau, ne perd pas une deuxième fois
    Soit j'arrête de prospecter "Safran SA"
    Quand la fin de la prospection de "Safran SA" est publiée de nouveau
    Alors "TMA 2027" est perdue pour la raison "Projet abandonné", sans commentaire
    Et l'événement « OpportunityLost » n'est publié qu'une fois
    Et la fin de la prospection n'échoue pour aucune opportunité

  Scénario: Une opportunité effacée avant la fin de la prospection n'est pas perdue
    Soit j'efface l'opportunité "TMA 2027"
    Quand la perte de "TMA 2027" parvient après son effacement
    Alors ce n'est pas refusé
    Et aucun événement « OpportunityLost » n'est publié

  Scénario: Une opportunité effacée avant l'oubli de son interlocuteur n'est pas touchée
    Soit j'efface l'opportunité "Audit SI 2027"
    Quand l'oubli de "Nicolas Bonnet" parvient à "Audit SI 2027"
    Alors ce n'est pas refusé
    Et aucun événement « InterlocutorForgotten » n'est publié

  Scénario: L'oubli d'un contact ne touche pas une opportunité qui ne le nomme pas
    Quand l'oubli de "Nicolas Bonnet" parvient à "TMA 2027"
    Alors ce n'est pas refusé
    Et "TMA 2027" n'a plus d'interlocuteur
    Et aucun événement « InterlocutorForgotten » n'est publié

  Scénario: Un interlocuteur oublié disparaît de l'opportunité
    Quand j'efface le contact "Nicolas Bonnet"
    Alors "Audit SI 2027" n'a plus d'interlocuteur
    Et les événements publiés comprennent :
      | événement             | compte    | membre   | moment             |
      | InterlocutorForgotten | SOLEAN IT | personne | 14/12/2026 à 16h30 |
