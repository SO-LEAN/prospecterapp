# language: fr
@RegisterAMember @CollectTheMemberProfile
Fonctionnalité: Inscrire un membre
  En tant qu'administrateur d'un compte
  Je veux inscrire un collègue à mon compte, avec son propre profil, qu'il complète lui-même, et seulement les rôles dont il a besoin
  Afin qu'il prospecte sans voir ce qui ne le regarde pas

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"

  Scénario: Un administrateur inscrit un prospecteur sans le droit aux données personnelles
    Soit je suis connecté en tant que "Michel"
    Quand j'inscris "Alan" à mon compte :
      | rôles | prospecteur |
    Alors "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"
    Et "Alan" n'a pas le droit aux données personnelles

  Scénario: Le profil du membre inscrit est recueilli avec l'e-mail avec lequel il se connecte, pour qu'il le complète
    Soit je suis connecté en tant que "Michel"
    Quand j'inscris "Alan" à mon compte :
      | rôles               | prospecteur     |
      | e-mail de connexion | alan@exemple.fr |
    Alors le profil de "Alan" est :
      | prénom |                 |
      | nom    |                 |
      | e-mail | alan@exemple.fr |

  Scénario: Le profil du membre inscrit reste sans e-mail quand un autre profil du compte a déjà celui avec lequel il se connecte
    Soit "Grace" est membre de "SOLEAN IT" avec le profil :
      | e-mail | alan@exemple.fr |
    Et je suis connecté en tant que "Michel"
    Quand j'inscris "Alan" à mon compte :
      | rôles               | prospecteur     |
      | e-mail de connexion | alan@exemple.fr |
    Alors le profil de "Alan" est :
      | prénom |  |
      | nom    |  |
      | e-mail |  |

  Scénario: Un administrateur donne le droit aux données personnelles
    Soit je suis connecté en tant que "Michel"
    Quand j'inscris "Ada" à mon compte :
      | rôles | prospecteur, données personnelles |
    Alors "Ada" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA"
    Et "Ada" a le droit aux données personnelles

  Scénario: Un administrateur inscrit un autre administrateur
    Soit je suis connecté en tant que "Michel"
    Quand j'inscris "Grace" à mon compte :
      | rôles | prospecteur, administrateur |
    Alors "Grace" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR, ROLE_ADMIN"
    Et "Grace" a le droit aux données personnelles

  Scénario: Un membre inscrit a son propre profil, jamais celui d'un autre membre
    Soit je suis connecté en tant que "Michel"
    Et mon profil est :
      | prénom | Michel |
      | nom    | Maier  |
    Quand j'inscris "Alan" à mon compte :
      | rôles | prospecteur |
    Alors le profil de "Alan" n'est pas celui de "Michel"
    Et le profil de "Michel" est :
      | prénom | Michel |
      | nom    | Maier  |

  Scénario: Seul un administrateur inscrit un membre
    Soit "Grace" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Grace"
    Quand j'inscris "Alan" à mon compte :
      | rôles | prospecteur |
    Alors c'est refusé : "Only the account's administrators can register a member"

  Scénario: Un membre a au moins un rôle de travail
    Soit je suis connecté en tant que "Michel"
    Quand j'inscris "Alan" à mon compte :
      | rôles |  |
    Alors c'est refusé : "A member needs at least one role: prospector, personal data or administrator"

  Scénario: Un membre retiré, invité à nouveau avec son e-mail, revient avec ce qu'il avait
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.fr"
    Et je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand j'invite "alan@exemple.fr" à mon compte :
      | rôles | prospecteur, données personnelles |
    Alors "Alan" est dans l'équipe de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR, ROLE_PERSONAL_DATA"
    Et les événements publiés comprennent :
      | événement        | compte    | membre | moment             |
      | MemberReinstated | SOLEAN IT | Michel | 15/10/2026 à 09h00 |

  Scénario: Un membre de mon équipe n'est pas invité une seconde fois
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.fr"
    Et je suis connecté en tant que "Michel"
    Quand j'invite "alan@exemple.fr" à mon compte :
      | rôles | prospecteur, données personnelles |
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"
    Et "Alan" est membre de "SOLEAN IT" avec les rôles "ROLE_USER, ROLE_PROSPECTOR"

  Scénario: Un membre retiré d'un autre compte n'est pas invité dans le mien
    Soit l'organisation "ACME" qui utilise Prospecter
    Et "Grace" est administrateur de "ACME"
    Et "Alan" est membre de "ACME" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.fr"
    Et je suis connecté en tant que "Grace"
    Et j'ai retiré "Alan" du compte
    Et je suis connecté en tant que "Michel"
    Quand j'invite "alan@exemple.fr" à mon compte :
      | rôles | prospecteur |
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"
    Et "Alan" n'est pas dans l'équipe de "SOLEAN IT"

  Scénario: Un membre retiré invité à nouveau garde au moins un rôle de travail
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.fr"
    Et je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Quand j'invite "alan@exemple.fr" à mon compte :
      | rôles |  |
    Alors c'est refusé : "A member needs at least one role: prospector, personal data or administrator"
    Et "Alan" n'est pas dans l'équipe de "SOLEAN IT"

  Scénario: Seul un administrateur invite à nouveau un membre retiré
    Soit "Alan" est membre de "SOLEAN IT" sans le droit aux données personnelles
    Et "Alan" se connecte avec "alan@exemple.fr"
    Et "Ada" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Michel"
    Et j'ai retiré "Alan" du compte
    Et je suis connecté en tant que "Ada"
    Quand j'invite "alan@exemple.fr" à mon compte :
      | rôles | prospecteur |
    Alors c'est refusé : "Only the account's administrators can register a member"
    Et "Alan" n'est pas dans l'équipe de "SOLEAN IT"

  Scénario: Une personne qui se connecte sans être membre, après s'être inscrite seule, n'est pas invitée avec son e-mail
    Soit une personne qui n'est membre d'aucun compte se connecte avec "ada@exemple.fr"
    Et je suis connecté en tant que "Michel"
    Quand j'invite "ada@exemple.fr" à mon compte :
      | rôles | prospecteur |
    Alors c'est refusé : "A member already signs in with this email"
    Et le refus porte sur le champ "email", pour la raison "loginEmailTaken"

  Scénario: Seul un administrateur invite, quel que soit l'e-mail
    Soit une personne qui n'est membre d'aucun compte se connecte avec "ada@exemple.fr"
    Et "Grace" est membre de "SOLEAN IT" avec le droit aux données personnelles
    Et je suis connecté en tant que "Grace"
    Quand j'invite "ada@exemple.fr" à mon compte :
      | rôles | prospecteur |
    Alors c'est refusé : "Only the account's administrators can register a member"
