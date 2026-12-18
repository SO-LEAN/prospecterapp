# language: fr
@CloseTheRemovedHostsBooking
Fonctionnalité: Couper la prise de rendez-vous d'un membre retiré
  En tant qu'administrateur d'un compte
  Je veux que le lien public d'un membre que je retire ne propose plus de créneau
  Afin que personne ne réserve un membre qui ne travaille plus avec nous

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et "Michel" est administrateur de "SOLEAN IT"
    Et "Alan" est membre de "SOLEAN IT" avec le droit aux données personnelles

  Scénario: La prise de rendez-vous d'un membre retiré est coupée
    Soit je suis connecté en tant que "Alan"
    Et mon compte Google est connecté
    Et mes plages sont réglées
    Et ma prise de rendez-vous est active
    Et je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors la prise de rendez-vous de "Alan" est coupée

  Scénario: Un membre sans page de prise de rendez-vous est retiré sans rien ouvrir
    Soit je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors aucune réaction au retrait n'échoue
    Et "Alan" n'a pas de page de prise de rendez-vous
    Et aucun événement « BookingClosed » n'est publié

  Scénario: Une prise de rendez-vous déjà coupée le reste, sans rien publier
    Soit je suis connecté en tant que "Alan"
    Et mon compte Google est connecté
    Et ma prise de rendez-vous est active
    Et je l'ai coupée
    Et je suis connecté en tant que "Michel"
    Quand je retire "Alan" du compte
    Alors aucune réaction au retrait n'échoue
    Et la prise de rendez-vous de "Alan" est coupée
    Et l'événement « BookingClosed » n'est publié qu'une fois
