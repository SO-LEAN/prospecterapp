# language: fr
@ChangeMyLanguage @ViewMyAccount
Fonctionnalité: Choisir ma langue
  En tant que membre
  Je veux utiliser Prospecter en français ou en anglais
  Afin de le lire dans ma langue, sur tous mes appareils

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: Je choisis l'anglais
    Quand je choisis la langue "en"
    Alors ma langue est "en"

  Scénario: Une langue non proposée est refusée
    Quand je choisis la langue "de"
    Alors c'est refusé : "Prospecter speaks French (fr) or English (en)"
    Et je n'ai choisi aucune langue

  Scénario: Je reviens au français
    Soit je choisis la langue "en"
    Quand je choisis la langue "fr"
    Alors ma langue est "fr"

  Scénario: Ma langue n'est qu'à moi
    Soit un autre membre de "SOLEAN IT" a choisi la langue "en"
    Quand je consulte mon compte
    Alors je n'ai choisi aucune langue
