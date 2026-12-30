# language: fr
@EraseCampaign @ForgetRecipientOfForgottenContact @ProcessRecipientOfCampaignExchange @DismissRecipient @ReopenRecipientOfErasedExchange @PutTags @ForgetTagsOfForgottenContact @ForgetTagsOfUnprospectedOrganization
Fonctionnalité: Chaque intention de Campaigns enregistre son événement
  En tant que mainteneur
  Je veux que chaque intention de Campaigns enregistre son événement, même quand aucun contexte ne le lit encore
  Afin qu'un autre contexte puisse réagir à une création comme à une suppression
  L'événement porte le moment de la commande, et le membre qui a agi, ou personne pour une réaction du système ou l'exploitation

  Contexte:
    Soit nous sommes le 16/11/2026 à 17h00
    Et l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT", taguée "#IT_SERVICES_FIRM"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Alan Turing" de "ACME" a l'adresse e-mail "alan@acme.test"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et la campagne "Relance" démarrée, canal "E-mail", avec "Ada Lovelace" et "Alan Turing"

  Scénario: L'exploitation efface une campagne
    Quand l'exploitation efface la campagne "Relance"
    Alors les événements publiés comprennent :
      | événement      | compte    | membre   | moment             |
      | CampaignErased | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Un échange noté dans la campagne traite son destinataire
    Quand j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Alors les événements publiés comprennent :
      | événement          | compte    | membre   | personne     | moment             |
      | RecipientProcessed | SOLEAN IT | personne | Ada Lovelace | 16/11/2026 à 17h00 |

  Scénario: Le dernier destinataire traité termine la campagne
    Soit "Alan Turing" est écarté de la campagne "Relance"
    Quand j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Alors les événements publiés comprennent :
      | événement          | compte    | membre   | moment             |
      | RecipientProcessed | SOLEAN IT | personne | 16/11/2026 à 17h00 |
      | CampaignEnded      | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Un échange noté quand d'autres restent à traiter ne termine pas la campagne
    Quand j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Alors aucun événement « CampaignEnded » n'est publié

  Scénario: Écarter le dernier destinataire termine la campagne
    Soit "Alan Turing" est écarté de la campagne "Relance"
    Quand j'écarte "Ada Lovelace" de la campagne "Relance"
    Alors les événements publiés comprennent :
      | événement          | compte    | membre | moment             |
      | RecipientDismissed | SOLEAN IT | moi    | 16/11/2026 à 17h00 |
      | CampaignEnded      | SOLEAN IT | moi    | 16/11/2026 à 17h00 |

  Scénario: Effacer le dernier contact à traiter termine la campagne
    Soit "Alan Turing" est écarté de la campagne "Relance"
    Quand j'efface le contact "Ada Lovelace"
    Alors les événements publiés comprennent :
      | événement          | compte    | membre   | moment             |
      | RecipientForgotten | SOLEAN IT | personne | 16/11/2026 à 17h00 |
      | CampaignEnded      | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Supprimer l'échange remet le destinataire à traiter
    Soit j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Quand je supprime l'échange de "Ada Lovelace"
    Alors les événements publiés comprennent :
      | événement         | compte    | membre   | moment             |
      | RecipientReopened | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Supprimer l'échange du dernier destinataire relance la campagne terminée
    Soit "Alan Turing" est écarté de la campagne "Relance"
    Et j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Quand je supprime l'échange de "Ada Lovelace"
    Alors les événements publiés comprennent :
      | événement         | compte    | membre   | moment             |
      | RecipientReopened | SOLEAN IT | personne | 16/11/2026 à 17h00 |
      | CampaignResumed   | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Supprimer l'échange d'une campagne arrêtée ne la relance pas
    Soit j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Et j'arrête la campagne "Relance"
    Quand je supprime l'échange de "Ada Lovelace"
    Alors aucun événement « CampaignResumed » n'est publié

  Scénario: Un échange effacé avec son organisation laisse son destinataire traité, sans lien
    Soit j'ai noté pour "Ada Lovelace" dans la campagne "Relance" un e-mail émis
    Et l'organisation "Globex" appartient à "SOLEAN IT"
    Et je rattache le contact "Ada Lovelace" à "Globex"
    Quand j'arrête de prospecter "ACME"
    Alors les événements publiés comprennent :
      | événement                  | compte    | membre   | moment             |
      | RecipientExchangeForgotten | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Un contact effacé quitte la campagne et emporte ses tags
    Soit "Ada Lovelace" est tagué "#CLIENT"
    Quand j'efface le contact "Ada Lovelace"
    Alors les événements publiés comprennent :
      | événement            | compte    | membre   | personne     | moment             |
      | RecipientForgotten   | SOLEAN IT | personne | Ada Lovelace | 16/11/2026 à 17h00 |
      | ContactTagsForgotten | SOLEAN IT | personne | Ada Lovelace | 16/11/2026 à 17h00 |

  Scénario: Une organisation qu'on ne prospecte plus emporte ses tags
    Quand j'arrête de prospecter "ACME"
    Alors les événements publiés comprennent :
      | événement                 | compte    | membre   | moment             |
      | OrganizationTagsForgotten | SOLEAN IT | personne | 16/11/2026 à 17h00 |

  Scénario: Les premiers tags d'un contact ouvrent son tagging
    Quand je tague "Ada Lovelace" avec "#CLIENT"
    Alors les événements publiés comprennent :
      | événement             | compte    | membre | personne     | moment             |
      | ContactTaggingStarted | SOLEAN IT | moi    | Ada Lovelace | 16/11/2026 à 17h00 |

  Scénario: D'autres tags sur un contact déjà tagué gardent son tagging
    Soit "Ada Lovelace" est tagué "#CLIENT"
    Quand je tague "Ada Lovelace" avec "#VIP"
    Alors aucun événement « ContactTaggingStarted » n'est publié

  Scénario: Les premiers tags d'une organisation ouvrent son tagging
    Soit l'organisation "Globex" appartient à "SOLEAN IT"
    Quand je tague "Globex" avec "#IT_SERVICES_FIRM"
    Alors les événements publiés comprennent :
      | événement                  | compte    | membre | moment             |
      | OrganizationTaggingStarted | SOLEAN IT | moi    | 16/11/2026 à 17h00 |
