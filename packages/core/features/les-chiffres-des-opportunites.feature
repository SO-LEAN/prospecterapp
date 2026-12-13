# language: fr
@ConsultFigures @RebuildFigures @Reporting/RecordOpportunityFacts
Fonctionnalité: Les chiffres des opportunités
  En tant que prospecteur
  Je veux savoir ce que mes opportunités m'apprennent

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" appartient à "SOLEAN IT"
    Et les chiffres ont été recalculés
    Et nous sommes le 01/12/2026 à 10h00

  Scénario: Le taux de transformation
    Soit 2 opportunités gagnées, 3 perdues et 4 ouvertes
    Quand je consulte les chiffres
    Alors le taux de transformation est de 40 %
    Et les opportunités ouvertes n'y comptent pas

  Scénario: Le temps moyen par étape
    Soit une opportunité restée 4 jours en "Découverte" et une autre 10 jours
    Quand je consulte les chiffres
    Alors le temps moyen en "Découverte" est de 7 jours

  Scénario: Une étape sautée ne compte pas
    Soit une opportunité passée de "Découverte" à "Proposition"
    Alors elle ne compte pas dans le temps moyen en "Qualification"

  Scénario: Les raisons de perte
    Soit 2 opportunités perdues pour le prix et 1 pour le timing
    Quand je consulte les chiffres
    Alors les raisons de perte sont le prix 2 fois, le timing 1 fois

  Scénario: Une opportunité effacée ne compte plus
    Soit une opportunité gagnée, puis effacée
    Quand je consulte les chiffres
    Alors elle ne compte plus

  Scénario: Recalculer les chiffres
    Soit 2 opportunités gagnées, 3 perdues et 4 ouvertes
    Et une opportunité restée 4 jours en "Découverte" et une autre 10 jours
    Et 2 opportunités perdues pour le prix et 1 pour le timing
    Quand l'exploitation recalcule les chiffres
    Alors les chiffres des opportunités sont les mêmes qu'avant
