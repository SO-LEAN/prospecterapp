# language: fr
@StopProspecting @DetachFromHoldingNoLongerProspected @ForgetContactLeftWithoutOrganization @StopKeepingExchange @EraseExchangeLeftWithoutOrganization
Fonctionnalité: Arrêter de prospecter une organisation
  En tant que prospecteur
  Je veux retirer une organisation de la base de prospection de mon compte
  Afin de ne garder que les organisations que nous prospectons, et pas les données de leurs contacts

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et l'organisation "Groupe ACME" appartient à "SOLEAN IT"

  Scénario: L'organisation n'est plus prospectée
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand j'arrête de prospecter "ACME"
    Et je consulte l'organisation "ACME"
    Alors c'est introuvable

  Scénario: Ses filiales n'ont plus de holding
    Soit nous sommes le 14/11/2026 à 10h00
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et "ACME" est rattachée à la holding "Groupe ACME"
    Quand j'arrête de prospecter "Groupe ACME"
    Alors l'organisation "ACME" est enregistrée avec :
      | holding | |
    Et les événements de "ACME" sont "DetachedFromHolding"
    Et les événements publiés comprennent :
      | événement           | compte    | membre | moment             |
      | DetachedFromHolding | SOLEAN IT | moi    | 14/11/2026 à 10h00 |

  Scénario: La réaction à l'arrêt détache une filiale à la fois
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "ACME Alsace" appartient à "SOLEAN IT"
    Et "ACME" est rattachée à la holding "Groupe ACME"
    Et "ACME Alsace" est rattachée à la holding "Groupe ACME"
    Quand la réaction à l'arrêt de "Groupe ACME" détache "ACME"
    Alors l'organisation "ACME" est enregistrée avec :
      | holding | |
    Et l'organisation "ACME Alsace" est enregistrée avec :
      | holding | Groupe ACME |
    Et les événements de "ACME" sont "DetachedFromHolding"

  Scénario: La réaction à l'arrêt laisse une filiale rattachée depuis à une autre holding
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Holding Bis" appartient à "SOLEAN IT"
    Et "ACME" est rattachée à la holding "Holding Bis"
    Quand la réaction à l'arrêt de "Groupe ACME" détache "ACME"
    Alors la réaction aboutit
    Et l'organisation "ACME" est enregistrée avec :
      | holding | Holding Bis |
    Et aucun événement « DetachedFromHolding » n'est publié
    Et la réaction n'a pas réécrit "ACME"

  Scénario: La réaction à l'arrêt laisse une filiale détachée depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'arrêt de "Groupe ACME" détache "ACME"
    Alors la réaction aboutit
    Et aucun événement « DetachedFromHolding » n'est publié
    Et la réaction n'a pas réécrit "ACME"

  Scénario: La réaction à l'arrêt ne fait rien pour une filiale effacée depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'arrêt de "Groupe ACME" détache une filiale effacée depuis
    Alors la réaction aboutit
    Et aucun événement « DetachedFromHolding » n'est publié

  Scénario: Ses contacts sans autre organisation sont effacés, les autres restent
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Grace Hopper" de "ACME" a l'adresse e-mail "grace@navy.test"
    Et "Grace Hopper" est un contact de "Groupe ACME"
    Quand j'arrête de prospecter "ACME"
    Et je consulte la fiche de "Ada Lovelace"
    Alors c'est introuvable
    Quand je consulte la fiche de "Grace Hopper"
    Alors je vois la fiche :
      | e-mail | grace@navy.test |

  Scénario: Sans le droit, une organisation sans contact s'arrête quand même
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT" sans le droit aux données personnelles
    Quand j'arrête de prospecter "ACME"
    Alors ce n'est pas refusé

  Scénario: Chaque échange est effacé par sa propre réaction
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté 3 échanges avec "ACME" elle-même
    Quand j'arrête de prospecter "ACME"
    Alors 3 échanges à effacer sont publiés
    Et ses 3 échanges sont effacés

  Scénario: Un échange déjà effacé ne fait pas échouer la réaction
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et j'ai noté un appel reçu de "ACME" elle-même
    Et j'arrête de prospecter "ACME"
    Quand l'échange à effacer est publié de nouveau
    Alors ce n'est pas refusé
    Et rien de plus n'est écrit

  Scénario: La réaction à l'arrêt cesse de garder un échange à la fois
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME" est aussi contact de "Groupe ACME"
    Et j'ai noté 2 échanges avec "Ada Lovelace"
    Quand la réaction à l'arrêt de "ACME" cesse de garder son premier échange noté
    Alors son premier échange noté est gardé pour "Groupe ACME"
    Et son second échange noté est gardé pour "ACME" et "Groupe ACME"

  Scénario: La réaction à l'arrêt efface l'échange que plus aucune organisation ne garde
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et j'ai noté 2 échanges avec "Ada Lovelace"
    Quand la réaction à l'arrêt de "ACME" cesse de garder son premier échange noté
    Alors seul son premier échange noté est effacé

  Scénario: La réaction à l'arrêt ne fait rien pour un échange effacé depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction à l'arrêt de "ACME" cesse de garder un échange effacé depuis
    Alors la réaction aboutit

  Scénario: La réaction efface un contact laissé sans organisation à la fois
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME" a l'adresse e-mail "ada@acme.test"
    Et le contact "Grace Hopper" de "ACME" a l'adresse e-mail "grace@navy.test"
    Quand la réaction aux contacts laissés sans organisation efface "Ada Lovelace"
    Et je consulte la fiche de "Ada Lovelace"
    Alors c'est introuvable
    Quand je consulte la fiche de "Grace Hopper"
    Alors je vois la fiche :
      | e-mail | grace@navy.test |

  Scénario: La réaction ne fait rien pour un contact laissé sans organisation effacé depuis
    Soit je suis connecté en tant que prospecteur de "SOLEAN IT"
    Quand la réaction aux contacts laissés sans organisation efface un contact effacé depuis
    Alors la réaction aboutit
