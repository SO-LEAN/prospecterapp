# language: fr
@ConsultPublicBookingPage
Fonctionnalité: Consulter une page de prise de rendez-vous
  En tant que personne à qui un prospecteur a donné son lien public
  Je veux voir ses créneaux, de la durée qu'il a choisie, à partir de demain et sur deux semaines, sans me connecter
  Afin d'en choisir un libre, jamais un créneau pris où il a déjà un échange planifié

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon compte Google est connecté
    Et nous sommes le 23/11/2026 à 10h00
    Et je règle mes plages :
      | jour  | de    | à     |
      | lundi | 14:00 | 15:00 |
      | mardi | 09:00 | 09:30 |

  Scénario: Les créneaux libres commencent demain, par 15 minutes
    Soit ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors ses premiers créneaux sont :
      | mardi 24/11/2026 09:00 |
      | mardi 24/11/2026 09:15 |
      | lundi 30/11/2026 14:00 |
      | lundi 30/11/2026 14:15 |
      | lundi 30/11/2026 14:30 |
      | lundi 30/11/2026 14:45 |

  Scénario: La page dit qui reçoit, de quelle organisation, et à l'heure de quel fuseau
    Soit mon profil est :
      | prénom | Grace                |
      | nom    | Hopper               |
      | e-mail | grace@solean-it.test |
    Et j'ai une image "grace.jpg" de 4096 octets
    Et je change ma photo avec "grace.jpg"
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il présente "Grace Hopper" de "SOLEAN IT", avec la photo "https://storage.test/grace.jpg"
    Et ses créneaux sont à l'heure de "Europe/Paris"

  Scénario: La page montre le logo du compte de son prospecteur
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il montre le logo "https://storage.test/solean.png"

  Scénario: Sans logo, la page montre le nom de l'organisation de son prospecteur
    Soit ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il montre l'organisation "SOLEAN IT", sans logo

  Scénario: La page montre le nouveau logo du compte
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et le compte "SOLEAN IT" a le logo "solean-2027.png"
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il montre le logo "https://storage.test/solean-2027.png"

  Scénario: La page n'a plus le logo que le compte a retiré
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et le logo du compte "SOLEAN IT" a été retiré
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il montre l'organisation "SOLEAN IT", sans logo

  Scénario: Pas de créneau le jour même
    Soit ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors aucun créneau n'est le 23/11/2026

  Scénario: Les créneaux vont jusqu'à 14 jours
    Soit ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors le dernier créneau est le lundi 07/12/2026 à 14h45

  Scénario: Un créneau pris reste visible, sans être réservable
    Soit ma plage du mardi de 9h00 à 10h00
    Et ma prise de rendez-vous est active
    Et j'ai planifié un appel avec "Ada Lovelace" le 24/11/2026 à 9h15 pour 15 minutes
    Quand on ouvre mon lien public
    Alors le 24/11/2026 montre les créneaux 9h00, 9h15, 9h30 et 9h45
    Et le créneau du 24/11/2026 à 9h15 est pris
    Et le créneau du 24/11/2026 à 9h00 est libre

  Scénario: Un créneau pris ne dit rien de ce qui l'occupe
    Soit ma prise de rendez-vous est active
    Et on a réservé par mon lien public avec "ada@acme.fr" le 24/11/2026 à 9h00
    Quand on ouvre mon lien public
    Alors le créneau du 24/11/2026 à 9h00 dit seulement qu'il est pris

  Scénario: Un créneau occupé en partie est pris
    Soit des créneaux de 30 minutes
    Et ma prise de rendez-vous est active
    Et j'ai planifié un appel avec "Ada Lovelace" le 30/11/2026 à 14h15 pour 15 minutes
    Quand on ouvre mon lien public
    Alors le créneau du 30/11/2026 à 14h00 est pris
    Et le créneau du 30/11/2026 à 14h30 est libre

  Scénario: La page dit combien de temps durent ses créneaux
    Soit des créneaux de 30 minutes
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors ses créneaux durent 30 minutes

  Scénario: Une période inactive n'a pas de créneau
    Soit ma prise de rendez-vous est active
    Et j'ai ajouté une période inactive du 30/11/2026 au 30/11/2026
    Quand on ouvre mon lien public
    Alors aucun créneau n'est le 30/11/2026

  Scénario: Un jour férié du compte n'a pas de créneau
    Soit le compte est à Strasbourg
    Et ma plage du vendredi de 9h00 à 10h00
    Et ma prise de rendez-vous est active
    Et nous sommes le 20/03/2027 à 10h00
    Quand on ouvre mon lien public
    Alors aucun créneau n'est le 26/03/2027

  Scénario: Un jour férié de l'année suivante n'a pas de créneau
    Soit ma plage du vendredi de 9h00 à 10h00
    Et ma prise de rendez-vous est active
    Et nous sommes le 28/12/2026 à 10h00
    Quand on ouvre mon lien public
    Alors aucun créneau n'est le 01/01/2027

  Scénario: Un jour férié d'une autre région garde ses créneaux
    Soit le compte est à Paris
    Et ma plage du vendredi de 9h00 à 10h00
    Et ma prise de rendez-vous est active
    Et nous sommes le 20/03/2027 à 10h00
    Quand on ouvre mon lien public
    Alors le 26/03/2027 montre les créneaux 9h00, 9h15, 9h30 et 9h45

  Scénario: Une page active propose les canaux de son prospecteur
    Soit ma prise de rendez-vous est active, en proposant la visio
    Quand on ouvre mon lien public
    Alors il propose mes créneaux
    Et il propose la visio seulement

  Scénario: Un lien coupé ne montre rien, sans dire pourquoi
    Soit ma prise de rendez-vous est active
    Et je l'ai coupée
    Quand on ouvre mon lien public
    Alors il ne montre rien, sans dire pourquoi

  Scénario: Un lien changé ne montre rien, sans dire pourquoi
    Soit ma prise de rendez-vous est active
    Et je change de lien
    Quand on ouvre l'ancien lien
    Alors il ne montre rien, sans dire pourquoi

  Scénario: Un lien inconnu ne montre rien, sans dire pourquoi
    Quand on ouvre le lien public "AbCdEfGhIjKlMnOpQrStUv"
    Alors il ne montre rien, sans dire pourquoi

  Scénario: Le lien d'un prospecteur sans le droit aux données personnelles ne montre rien, sans dire pourquoi
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Et mon compte Google est connecté
    Et je règle mes plages :
      | jour  | de    | à     |
      | mardi | 09:00 | 09:30 |
    Et ma prise de rendez-vous est active
    Quand on ouvre mon lien public
    Alors il ne montre rien, sans dire pourquoi

  Scénario: Sans Google connecté, aucun créneau n'est proposé
    Soit ma prise de rendez-vous est active
    Et Google refuse mon jeton
    Quand on ouvre mon lien public
    Alors il ne montre rien, sans dire pourquoi
