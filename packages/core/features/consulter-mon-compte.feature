# language: fr
@ViewMyAccount
Fonctionnalité: Consulter mon compte
  En tant qu'utilisateur
  Je veux voir mon profil et celui de mon organisation

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon profil est :
      | prénom | Ada                |
      | nom    | Lovelace           |
      | e-mail | ada@solean-it.test |

  Scénario: Je consulte mon compte
    Quand je consulte mon compte
    Alors je vois mon compte :
      | prénom                             | Ada                |
      | nom                                | Lovelace           |
      | e-mail                             | ada@solean-it.test |
      | raison sociale de mon organisation | SOLEAN IT          |
      | mes rôles                          | ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA |

  Scénario: Je vois ce que je peux changer de mon profil et de mon organisation
    Quand je consulte mon compte
    Alors je peux sur mon profil :
      | changer le nom          |
      | changer la fonction     |
      | changer les coordonnées |
      | changer la photo        |
    Et je peux sur mon organisation :
      | réviser l'identité |
      | déménager          |

  Scénario: Un administrateur peut changer le logo de son organisation et exiger la double authentification ou ne plus l'exiger
    Soit je suis connecté en tant qu'administrateur de "SOLEAN IT"
    Quand je consulte mon compte
    Alors je peux sur mon organisation :
      | réviser l'identité                        |
      | changer le logo                           |
      | déménager                                 |
      | exiger la double authentification         |
      | ne plus exiger la double authentification |

  Scénario: Un administrateur peut retirer le logo de son organisation quand elle en a un
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et je suis connecté en tant qu'administrateur de "SOLEAN IT"
    Quand je consulte mon compte
    Alors je peux sur mon organisation :
      | réviser l'identité                        |
      | changer le logo                           |
      | retirer le logo                           |
      | déménager                                 |
      | exiger la double authentification         |
      | ne plus exiger la double authentification |
