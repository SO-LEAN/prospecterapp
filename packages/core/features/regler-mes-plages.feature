# language: fr
@SetWeeklyWindows
Fonctionnalité: Régler mes plages
  En tant que prospecteur
  Je veux dire, jour par jour, à quelles heures de la semaine on peut me réserver
  Afin qu'on ne me propose des rendez-vous qu'à ces heures-là

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le client Google "client-solean" de secret "secret-solean" sert "SOLEAN IT"
    Et mon compte Google est connecté
    Et je lis l'heure de "Europe/Paris"
    Et nous sommes le 23/11/2026 à 10h00

  Scénario: Mes plages horaires de la semaine
    Quand je règle mes plages :
      | jour  | de    | à     |
      | lundi | 14:00 | 17:00 |
      | jeudi | 09:00 | 12:00 |
    Alors mes plages sont :
      | jour  | de    | à     |
      | lundi | 14:00 | 17:00 |
      | jeudi | 09:00 | 12:00 |
    Et mes plages sont à l'heure de "Europe/Paris"

  Scénario: Régler mes plages remplace les précédentes
    Soit mes plages sont réglées
    Quand je règle mes plages :
      | jour     | de    | à     |
      | mercredi | 08:30 | 10:45 |
    Alors mes plages sont :
      | jour     | de    | à     |
      | mercredi | 08:30 | 10:45 |

  Scénario: Une plage tient au moins un créneau de 15 minutes, au quart d'heure
    Quand je règle une plage le lundi de 14h00 à 14h10
    Alors c'est refusé : "A window must last at least 15 minutes"

  Scénario: Une plage qui finit avant de commencer
    Quand je règle une plage le lundi de 17h00 à 14h00
    Alors c'est refusé : "A window must last at least 15 minutes"

  Scénario: Une plage hors du quart d'heure
    Quand je règle une plage le lundi de 14h05 à 17h00
    Alors c'est refusé : "A window must start and end on a quarter hour"

  Scénario: Deux plages le lundi
    Soit des créneaux d'une heure
    Et ma prise de rendez-vous est active
    Quand je règle mes plages :
      | jour  | de    | à     |
      | lundi | 18:00 | 20:00 |
      | lundi | 12:00 | 14:00 |
    Alors mes plages sont :
      | jour  | de    | à     |
      | lundi | 12:00 | 14:00 |
      | lundi | 18:00 | 20:00 |
    Et ma page propose le lundi 12h00, 13h00, 18h00 et 19h00

  Scénario: Deux plages qui se chevauchent sont refusées
    Quand je règle mes plages :
      | jour  | de    | à     |
      | lundi | 09:00 | 12:00 |
      | lundi | 11:00 | 14:00 |
    Alors c'est refusé : "A day's windows must not overlap"
    Et le refus nomme le jour "monday"

  Scénario: Deux plages qui se touchent
    Soit des créneaux d'une heure
    Et ma prise de rendez-vous est active
    Quand je règle mes plages :
      | jour  | de    | à     |
      | lundi | 09:00 | 12:00 |
      | lundi | 12:00 | 14:00 |
    Alors mes plages sont :
      | jour  | de    | à     |
      | lundi | 09:00 | 12:00 |
      | lundi | 12:00 | 14:00 |
    Et ma page propose le lundi 09h00, 10h00, 11h00, 12h00 et 13h00

  Scénario: Je règle mes plages depuis New York
    Soit je lis l'heure de "America/New_York"
    Quand je règle une plage le lundi de 14h00 à 17h00
    Alors mes plages sont à l'heure de "America/New_York"

  Scénario: Un fuseau inconnu est refusé
    Quand je règle une plage le lundi de 14h00 à 17h00 à l'heure de "Mars/Olympus"
    Alors c'est refusé : "Unknown time zone Mars/Olympus"

  Scénario: Un jour inconnu est refusé
    Quand je règle une plage un jour qui n'existe pas, "funday"
    Alors c'est refusé : "A window must fall on a day of the week"
    Et le refus nomme le jour "funday"
