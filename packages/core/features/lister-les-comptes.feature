# language: fr
@ListTheAccounts
Fonctionnalité: Lister les comptes
  En tant que super administrateur de Prospecter
  Je veux voir les comptes des organisations qui utilisent Prospecter
  Afin de choisir celui auquel rattacher une inscription

  Scénario: Lister les comptes, le plus récent d'abord
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "Atelier Martin" qui utilise Prospecter
    Quand le super administrateur liste les comptes
    Alors il voit les comptes "Atelier Martin, SOLEAN IT", et aucun autre

  Scénario: Lister les comptes par tranches
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "Atelier Martin" qui utilise Prospecter
    Et l'organisation "Boulangerie Dupont" qui utilise Prospecter
    Quand le super administrateur liste les comptes, 2 à la fois
    Alors il voit les comptes "Boulangerie Dupont, Atelier Martin", puis d'autres
    Quand il liste les comptes suivants
    Alors il voit les comptes "SOLEAN IT", et aucun autre
