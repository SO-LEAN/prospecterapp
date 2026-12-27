# language: fr
@ChooseSlotDuration @SetWeeklyWindows
Fonctionnalité: Choisir la durée de mes créneaux
  En tant que prospecteur
  Je veux choisir la durée des créneaux de ma page de prise de rendez-vous : 15 minutes, 30 minutes ou 1 heure
  Afin qu'on réserve le temps dont j'ai vraiment besoin

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et mon compte Google est connecté
    Et je lis l'heure de "Europe/Paris"
    Et nous sommes le 23/11/2026 à 10h00

  Scénario: 15 minutes par défaut
    Soit ma page de prise de rendez-vous sans durée choisie
    Alors mes créneaux durent 15 minutes, comme aujourd'hui

  Scénario: Des créneaux de 30 minutes
    Soit ma plage du lundi de 14h00 à 16h00
    Et ma prise de rendez-vous est active
    Quand je choisis des créneaux de 30 minutes
    Alors mes créneaux durent 30 minutes
    Et ma page propose le lundi 14h00, 14h30, 15h00 et 15h30

  Scénario: Des créneaux d'une heure
    Soit ma plage du lundi de 14h00 à 16h30
    Et ma prise de rendez-vous est active
    Quand je choisis des créneaux d'une heure
    Alors ma page propose le lundi 14h00 et 15h00
    Et la demi-heure qui reste n'est pas proposée

  Scénario: Une durée hors de la liste est refusée
    Quand je choisis des créneaux de 20 minutes
    Alors c'est refusé : "Slots last 15, 30 or 60 minutes"
    Et le refus nomme la durée 20

  Scénario: Une durée que mes plages ne tiennent pas est refusée
    Soit ma plage du lundi de 14h00 à 14h30
    Quand je choisis des créneaux d'une heure
    Alors c'est refusé : "A window must last at least 60 minutes"
    Et le refus nomme la durée 60

  Scénario: Une plage plus courte qu'un créneau est refusée
    Soit des créneaux d'une heure
    Quand je règle une plage le lundi de 14h00 à 14h45
    Alors c'est refusé : "A window must last at least 60 minutes"
    Et le refus nomme la durée 60

  Scénario: Une plage d'un seul créneau
    Soit des créneaux d'une heure
    Quand je règle une plage le lundi de 14h00 à 15h00
    Alors mes plages sont :
      | jour  | de    | à     |
      | lundi | 14:00 | 15:00 |
