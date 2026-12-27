# language: fr
@ChangePersonContactDetails
Fonctionnalité: Changer mes coordonnées
  En tant qu'utilisateur
  Je veux tenir à jour mon téléphone, ma langue et mes liens
  Mon e-mail est celui avec lequel je me connecte : il ne change qu'une fois la nouvelle adresse vérifiée

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon profil est :
      | prénom | Ada                |
      | nom    | Lovelace           |
      | e-mail | ada@solean-it.test |

  Scénario: Seules mes coordonnées changent
    Quand je change mes coordonnées :
      | e-mail    | ada@solean-it.test |
      | téléphone | 06 00 00 00 00     |
      | langue    | EN                 |
    Alors mon compte est enregistré avec :
      | e-mail                     | ada@solean-it.test |
      | téléphone                  | +33 6 00 00 00 00 |
      | langue                     | EN                |
      | nom                        | Lovelace          |
      | langue de mon organisation |                   |

  Scénario: Je note mes liens, sans qu'ils soient exigés
    Quand je change mes coordonnées :
      | e-mail   | ada@solean-it.test                     |
      | liens  | linkedin.com/in/ada-lovelace?trk=share |
    Alors mon compte est enregistré avec :
      | liens | https://linkedin.com/in/ada-lovelace?trk=share |
    Quand je change mes coordonnées :
      | e-mail | ada@solean-it.test |
    Alors mon compte est enregistré avec :
      | liens | |

  Scénario: Mon e-mail ne change pas avec mes coordonnées
    Quand je change mes coordonnées :
      | e-mail | ada@lovelace.test |
    Alors c'est refusé : "A member's email changes only once they verify the new one"
    Et le refus porte sur le champ "email", pour la raison "memberEmailVerifiedFirst"
    Et mon compte est enregistré avec :
      | e-mail | ada@solean-it.test |
