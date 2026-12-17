# language: fr
@GiveTheProfileItsLoginEmail
Fonctionnalité: Donner au profil d'un membre l'e-mail avec lequel il se connecte
  En tant qu'exploitant de Prospecter
  Je veux donner aux profils sans e-mail des membres déjà inscrits l'e-mail avec lequel ils se connectent
  Afin que l'équipe distingue les membres qui n'ont pas encore complété leur profil

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter

  Scénario: Le profil sans e-mail d'un membre reçoit l'e-mail avec lequel il se connecte
    Soit "Alan" est membre de "SOLEAN IT" avec le profil :
      | prénom |  |
    Et "Alan" se connecte avec "alan@exemple.fr"
    Quand le profil de "Alan" reçoit son e-mail de connexion
    Alors le profil de "Alan" est :
      | prénom |                 |
      | nom    |                 |
      | e-mail | alan@exemple.fr |
    Et l'événement « PersonContactDetailsChanged » n'est publié qu'une fois

  Scénario: Un profil qui a déjà un e-mail le garde
    Soit "Alan" est membre de "SOLEAN IT" avec le profil :
      | prénom | Alan                  |
      | e-mail | alan.turing@solean.fr |
    Et "Alan" se connecte avec "alan@exemple.fr"
    Quand le profil de "Alan" reçoit son e-mail de connexion
    Alors le profil de "Alan" est :
      | prénom | Alan                  |
      | nom    |                       |
      | e-mail | alan.turing@solean.fr |

  Scénario: Le profil reste sans e-mail quand un autre profil du compte a déjà celui avec lequel le membre se connecte
    Soit "Grace" est membre de "SOLEAN IT" avec le profil :
      | e-mail | alan@exemple.fr |
    Et "Alan" est membre de "SOLEAN IT" avec le profil :
      | prénom |  |
    Et "Alan" se connecte avec "alan@exemple.fr"
    Quand le profil de "Alan" reçoit son e-mail de connexion
    Alors le profil de "Alan" est :
      | prénom |  |
      | nom    |  |
      | e-mail |  |

  Scénario: Le profil d'un membre qui n'a pas encore d'identifiants reste sans e-mail
    Soit "Alan" est membre de "SOLEAN IT" avec le profil :
      | prénom |  |
    Quand le profil de "Alan" reçoit son e-mail de connexion
    Alors le profil de "Alan" est :
      | prénom |  |
      | nom    |  |
      | e-mail |  |
