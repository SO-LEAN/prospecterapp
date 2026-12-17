# language: fr
Fonctionnalité: Les vacances scolaires viennent de l'Éducation nationale
  En tant que membre
  Je veux voir les vacances scolaires dans mon calendrier de vente
  Pour ne pas prévoir de vendre quand mes prospects sont en congés

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter, à Strasbourg
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  @ConsultMySalesCalendar
  Scénario: Les vacances de la zone B
    Soit les vacances d'hiver 2027 de la zone B déjà synchronisées
    Et les vacances d'hiver 2028 de la zone B déjà synchronisées
    Quand je consulte mon calendrier de vente pour février 2027
    Alors du samedi 20 février au lundi 8 mars 2027 sont des vacances d'hiver, zone B
