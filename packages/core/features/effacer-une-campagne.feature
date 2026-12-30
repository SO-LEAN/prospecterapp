# language: fr
@EraseCampaign @ForgetErasedCampaign @ForgetCampaignOfExchange
Fonctionnalité: Effacer une campagne
  En tant que mainteneur
  Je veux que l'exploitation efface une campagne de son compte, quel que soit son statut, et que cet effacement soit publié
  Afin de nettoyer un test ou de répondre à la demande d'une personne, sans qu'aucun échange ne nomme encore la campagne

  Contexte:
    Soit nous sommes le 16/11/2026 à 17h00
    Et l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Alan Turing" de "ACME" a l'adresse e-mail "alan@acme.test"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et la campagne "Relance Q4" démarrée, canal "E-mail", avec "Ada Lovelace" et "Alan Turing"

  Scénario: L'exploitation efface une campagne, même démarrée
    Quand l'exploitation efface la campagne "Relance Q4"
    Alors je n'ai plus de campagne
    Et Campaigns publie « CampaignErased », avec le compte "SOLEAN IT" et la campagne "Relance Q4", le 16/11/2026 à 17h00

  Scénario: Les échanges notés pour une campagne effacée ne la nomment plus, et restent dans leurs fils
    Soit j'ai noté pour "Ada Lovelace" dans la campagne "Relance Q4" un e-mail émis
    Quand l'exploitation efface la campagne "Relance Q4"
    Alors l'échange de "Ada Lovelace" reste dans sa timeline, sans campagne
    Et le fait publié de cet échange, présent, ne nomme plus de campagne

  Scénario: La campagne est cherchée dans son compte
    Soit l'organisation "Globex" qui utilise Prospecter
    Quand l'exploitation efface la campagne "Relance Q4" du compte "Globex"
    Alors le refus dit que la campagne "Relance Q4" est inconnue
    Et la campagne "Relance Q4" est toujours démarrée

  Scénario: Une campagne déjà effacée
    Soit l'exploitation a effacé la campagne "Relance Q4"
    Quand l'exploitation efface la campagne "Relance Q4"
    Alors le refus dit que la campagne "Relance Q4" est inconnue
    Et Campaigns n'a publié « CampaignErased » qu'une fois

  Scénario: Un échange supprimé depuis n'a plus de campagne à oublier
    Soit j'ai noté pour "Ada Lovelace" dans la campagne "Relance Q4" un e-mail émis
    Et l'exploitation a effacé la campagne "Relance Q4"
    Et je supprime l'échange de "Ada Lovelace"
    Quand l'effacement de la campagne parvient de nouveau à cet échange
    Alors cette réaction n'échoue pas
