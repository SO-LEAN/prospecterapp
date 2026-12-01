# language: fr
@ChangeMyPlatforms @ConsultMyPlatforms
Fonctionnalité: Mes plateformes de prospection
  En tant que membre
  Je veux garder mes liens vers mes plateformes de prospection (LinkedIn, Malt, Collective.work, Free-Work…)
  Afin de les ouvrir en un clic depuis Prospecter

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: Par défaut, je n'ai aucune plateforme
    Quand je consulte mes plateformes
    Alors je n'ai aucune plateforme

  Scénario: J'ajoute une plateforme
    Quand j'enregistre mes plateformes "https://www.malt.fr/"
    Alors mes plateformes sont :
      | adresse              | nom     |
      | https://www.malt.fr/ | malt.fr |

  Scénario: Une adresse sans protocole s'ouvre en https
    Quand j'enregistre mes plateformes "free-work.com/fr/tech-it/jobs"
    Alors mes plateformes sont :
      | adresse                                | nom           |
      | https://free-work.com/fr/tech-it/jobs | free-work.com |

  Scénario: Une adresse invalide est refusée
    Quand j'enregistre mes plateformes "malt"
    Alors c'est refusé : ""malt" is not the address of a web page"
    Et je n'ai aucune plateforme

  Scénario: J'ordonne mes plateformes
    Soit j'enregistre mes plateformes "https://www.malt.fr/", "https://collective.work/"
    Quand j'enregistre mes plateformes "https://collective.work/", "https://www.malt.fr/"
    Alors mes plateformes sont :
      | adresse                  | nom             |
      | https://collective.work/ | collective.work |
      | https://www.malt.fr/     | malt.fr         |

  Scénario: Je retire une plateforme
    Soit j'enregistre mes plateformes "https://www.malt.fr/", "https://collective.work/"
    Quand j'enregistre mes plateformes "https://collective.work/"
    Alors mes plateformes sont :
      | adresse                  | nom             |
      | https://collective.work/ | collective.work |

  Scénario: Je retire toutes mes plateformes
    Soit j'enregistre mes plateformes "https://www.malt.fr/"
    Quand je retire toutes mes plateformes
    Alors je n'ai aucune plateforme

  Scénario: Une même plateforme n'apparaît qu'une fois, à sa première place
    Quand j'enregistre mes plateformes "https://www.malt.fr/", "https://collective.work/", "https://www.malt.fr/"
    Alors mes plateformes sont :
      | adresse                  | nom             |
      | https://www.malt.fr/     | malt.fr         |
      | https://collective.work/ | collective.work |

  Scénario: Mes plateformes ne sont qu'à moi
    Soit un autre membre de "SOLEAN IT" a enregistré ses plateformes "https://www.malt.fr/"
    Quand je consulte mes plateformes
    Alors je n'ai aucune plateforme
