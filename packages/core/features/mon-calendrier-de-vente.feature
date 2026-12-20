# language: fr
@ViewMySalesCalendar
Fonctionnalité: Mon calendrier de vente
  En tant que membre
  Je veux connaître les jours fériés et les ponts probables de la région de mon compte
  Pour ne pas prévoir de vendre ces jours-là

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter, à Strasbourg
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: Les jours fériés d'Alsace-Moselle suivent l'adresse du compte
    Quand je consulte mon calendrier de vente pour avril 2026
    Alors le vendredi 3 avril 2026 est férié : Vendredi saint (Alsace-Moselle)
    Et le lundi 6 avril 2026 est férié : Lundi de Pâques
    Et il compte deux jours fériés
    Et il suit les jours fériés d'Alsace-Moselle

  Scénario: Ailleurs, onze jours fériés
    Soit le compte est à Paris
    Quand je consulte mon calendrier de vente pour 2026
    Alors il compte onze jours fériés, sans le Vendredi saint ni la Saint-Étienne
    Et il suit les jours fériés nationaux

  Scénario: Les ponts probables
    Quand je consulte mon calendrier de vente pour mai 2026
    Alors le vendredi 15 mai 2026 est un pont probable après l'Ascension
