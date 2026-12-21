# language: fr
@ViewPublicBookingCard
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
    Et mes plages sont réglées
    Et des créneaux de 30 minutes

  Scénario: La carte présente son hôte
    Soit ma prise de rendez-vous est active
    Quand un robot d'aperçu lit mon lien public
    Alors la carte présente son hôte, moi
    Et elle annonce des créneaux de 30 minutes, par Appel, Visio

  Scénario: Une page coupée ne nomme personne
    Soit ma prise de rendez-vous est active
    Et je l'ai coupée
    Quand un robot d'aperçu lit mon lien public
    Alors la carte est celle du site

  Scénario: Un code inconnu donne la carte du site
    Quand un robot d'aperçu lit le lien public "AbCdEfGhIjKlMnOpQrStUv"
    Alors la carte est celle du site
