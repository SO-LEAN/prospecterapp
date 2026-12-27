# language: fr
@RegisterTheFounder @CollectTheMemberProfile
Fonctionnalité: L'inscription d'un membre et le recueil de son profil enregistrent leur événement
  En tant que mainteneur
  Je veux que l'inscription du fondateur et le recueil du profil d'un membre enregistrent leur événement, même quand aucun contexte ne le lit encore
  Afin qu'un autre contexte puisse réagir à leur création
  L'événement porte le moment de la commande et le membre qui a agi : le fondateur, qui s'inscrit lui-même, ou l'administrateur qui inscrit son collègue

  Scénario: Le fondateur qui ouvre son compte s'inscrit comme tout membre, son profil recueilli
    Soit nous sommes le 16/11/2026 à 17h00
    Quand j'ouvre le compte de mon organisation :
      | raison sociale | SOLEAN IT |
    Alors les événements publiés comprennent :
      | événement        | compte     | membre | moment             |
      | AccountOpened    | mon compte | moi    | 16/11/2026 à 17h00 |
      | MemberRegistered | mon compte | moi    | 16/11/2026 à 17h00 |
      | ProfileCollected | mon compte | moi    | 16/11/2026 à 17h00 |

  Scénario: Le profil d'un membre qu'un administrateur inscrit est recueilli
    Soit nous sommes le 16/11/2026 à 17h00
    Et l'organisation "SOLEAN IT" qui utilise Prospecter
    Et "Michel" est administrateur de "SOLEAN IT"
    Et je suis connecté en tant que "Michel"
    Quand j'inscris "Alan" à mon compte :
      | rôles | prospecteur |
    Alors les événements publiés comprennent :
      | événement        | compte    | membre | personne | moment             |
      | ProfileCollected | SOLEAN IT | Michel | Alan     | 16/11/2026 à 17h00 |
