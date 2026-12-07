# language: fr
@ConsultPublicBookingCard
Fonctionnalité: Consulter la carte d'aperçu d'un lien de rendez-vous
  En tant que membre qui partage son lien de rendez-vous
  Je veux que l'aperçu me présente
  Afin qu'on ait envie de cliquer

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon compte Google est connecté
    Et nous sommes le 23/11/2026 à 10h00
    Et mon profil est :
      | prénom | Camille                |
      | nom    | Martin                 |
      | e-mail | camille@solean-it.test |
    Et j'ai une image "camille.jpg" de 4096 octets
    Et je change ma photo avec "camille.jpg"
    Et mes plages sont réglées
    Et des créneaux de 30 minutes

  Scénario: La carte présente l'hôte
    Soit ma prise de rendez-vous est active
    Quand un robot d'aperçu lit mon lien public
    Alors la carte présente "Camille Martin" de "SOLEAN IT", avec la photo "https://storage.test/camille.jpg"
    Et elle annonce des créneaux de 30 minutes, par Appel, Visio

  Scénario: La carte montre le logo du compte
    Soit le compte "SOLEAN IT" a le logo "solean.png"
    Et ma prise de rendez-vous est active
    Quand un robot d'aperçu lit mon lien public
    Alors la carte montre le logo "https://storage.test/solean.png"

  Scénario: La carte change avec la photo de l'hôte
    Soit ma prise de rendez-vous est active
    Et un robot d'aperçu a lu mon lien public
    Et j'ai une image "camille-2027.jpg" de 4096 octets
    Quand je change ma photo avec "camille-2027.jpg"
    Et un robot d'aperçu lit mon lien public
    Alors la carte présente "Camille Martin" de "SOLEAN IT", avec la photo "https://storage.test/camille-2027.jpg"

  Scénario: Une page coupée ne nomme personne
    Soit ma prise de rendez-vous est active
    Et je l'ai coupée
    Quand un robot d'aperçu lit mon lien public
    Alors la carte est celle du site

  Scénario: Un code inconnu donne la carte du site
    Quand un robot d'aperçu lit le lien public "AbCdEfGhIjKlMnOpQrStUv"
    Alors la carte est celle du site
