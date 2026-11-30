# language: fr
@ForgetContact @DetachForgottenContact
Fonctionnalité: Effacer un contact
  En tant que prospecteur
  Je veux effacer la fiche d'une personne que mon compte ne prospecte plus
  Afin de ne garder que les données personnelles utiles

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et l'organisation "Groupe ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et "Ada Lovelace" est un contact de "Groupe ACME"

  Scénario: La fiche effacée n'existe plus, et n'est plus le contact d'aucune organisation
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand j'efface la fiche de "Ada Lovelace"
    Alors "ACME" n'a pas de contact
    Et "Groupe ACME" n'a pas de contact
    Quand je consulte la fiche de "Ada Lovelace"
    Alors c'est introuvable

  Scénario: La réaction à l'effacement retire le contact d'une organisation à la fois
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'effacement de "Ada Lovelace" la retire de "ACME"
    Alors "ACME" n'a pas de contact
    Et l'événement « ContactRemoved » n'est publié qu'une fois
    Et les contacts de "Groupe ACME" sont :
      | Ada Lovelace |

  Scénario: La réaction à l'effacement ne change pas une organisation qui ne nomme plus le contact
    Soit l'organisation "Initech" appartient à "SOLEAN IT"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'effacement de "Ada Lovelace" la retire de "Initech"
    Alors la réaction aboutit
    Et "Initech" n'a pas de contact
    Et les contacts de "ACME" sont :
      | Ada Lovelace |

  Scénario: La réaction à l'effacement ne fait rien pour une organisation qui n'est plus prospectée
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'effacement de "Ada Lovelace" la retire de "Lumen"
    Alors la réaction aboutit
    Et les contacts de "ACME" sont :
      | Ada Lovelace |

  Scénario: Sans le droit, je ne peux pas effacer un contact
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand j'efface la fiche de "Ada Lovelace"
    Alors c'est refusé : "Only a member allowed to manage personal data can forget a prospected person"

  Scénario: Un membre n'est pas un contact : sa fiche ne s'efface pas
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "Grace" est membre de "SOLEAN IT" avec le profil :
      | prénom | Grace |
    Quand j'efface la fiche de "Grace"
    Alors c'est refusé : "Only a member allowed to manage personal data can forget a prospected person"

  Scénario: Le contact d'un autre compte est introuvable
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Linus Torvalds" de "Initech" a l'adresse e-mail "linus@kernel.test"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand j'efface la fiche de "Linus Torvalds"
    Alors c'est introuvable
