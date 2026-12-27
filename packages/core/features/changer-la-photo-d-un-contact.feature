# language: fr
@ChangePersonPicture @DiscardRemovedPicture
Fonctionnalité: Changer la photo d'un contact
  En tant que prospecteur
  Je veux mettre un visage sur un nom

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et le contact "Nicolas Bonnet" de "Safran SA"

  Scénario: La photo d'un contact est enregistrée dans le stockage
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai une image "nicolas.jpg" de 4096 octets
    Quand je change la photo de "Nicolas Bonnet" avec "nicolas.jpg"
    Alors je vois la fiche de "Nicolas Bonnet" avec :
      | photo | nicolas.jpg |
    Et le stockage contient "nicolas.jpg"

  Scénario: Sans le droit aux données personnelles, je ne peux pas changer sa photo
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Et j'ai une image "nicolas.jpg" de 4096 octets
    Quand je change la photo de "Nicolas Bonnet" avec "nicolas.jpg"
    Alors c'est refusé : "Only the person or a member allowed to manage personal data can change this person's data"

  Scénario: Sans le droit aux données personnelles, sa photo est masquée comme ses autres données
    Soit "Nicolas Bonnet" a la photo "nicolas.jpg"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Alors je vois la fiche de "Nicolas Bonnet" avec :
      | masquée | oui    |
      | photo   | aucune |

  Scénario: Le contact d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai une image "linus.jpg" de 4096 octets
    Quand je change la photo de "Linus Torvalds" avec "linus.jpg"
    Alors c'est introuvable, pour la raison "unknownPerson"

  Scénario: Effacer un contact retire sa photo du stockage
    Soit "Nicolas Bonnet" a la photo "nicolas.jpg"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand j'efface la fiche de "Nicolas Bonnet"
    Alors le stockage ne contient plus "nicolas.jpg"
