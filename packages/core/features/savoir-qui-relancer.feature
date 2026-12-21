# language: fr
@ViewWhoToFollowUp
Fonctionnalité: Savoir qui relancer
  En tant que prospecteur
  Je veux voir les organisations que je laisse refroidir : sans prochaine étape et silencieuses depuis 14 jours,
  et celles dont j'ai marqué un appel manqué
  Afin de les relancer avant qu'elles m'oublient

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et l'organisation "Safran SA" fait partie de mes organisations
    Et le contact "Nicolas Bonnet" de "Safran SA"
    Et nous sommes le 27/11/2026 à 10h00

  Scénario: Silencieuse depuis plus de 14 jours, sans prochaine étape
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 10/11/2026 à 9h00
    Quand je consulte qui relancer
    Alors "Safran SA" est à relancer, silencieuse depuis 17 jours
    Et son dernier échange est un appel du 10/11/2026 à 9h00

  Scénario: Une prochaine étape suffit
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 10/11/2026 à 9h00
    Et j'ai noté à faire pour "Safran SA" "Préparer la proposition" pour le 30/11/2026
    Quand je consulte qui relancer
    Alors "Safran SA" n'est pas à relancer

  Scénario: Un appel que j'ai marqué manqué est un appel manqué
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et nous sommes le 25/11/2026 à 10h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 26/11/2026 à 14h00
    Et nous sommes le 27/11/2026 à 10h00
    Et j'ai marqué cet appel manqué
    Quand je consulte qui relancer
    Alors "Kiabi SAS" est à relancer : appel manqué du 26/11/2026 à 14h00

  Scénario: Un appel en cours n'est pas un appel manqué
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et nous sommes le 25/11/2026 à 10h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 26/11/2026 à 14h00 pour 30 minutes
    Et nous sommes le 26/11/2026 à 14h10
    Quand je consulte qui relancer
    Alors "Kiabi SAS" n'est pas à relancer

  Scénario: Un appel passé que je n'ai pas encore traité n'est pas un appel manqué
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et nous sommes le 25/11/2026 à 10h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 26/11/2026 à 14h00
    Et nous sommes le 27/11/2026 à 10h00
    Quand je consulte qui relancer
    Alors "Kiabi SAS" n'est pas à relancer

  Scénario: Un appel noté sans aboutir est un appel manqué
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 26/11/2026 à 14h00 qui n'a pas abouti
    Quand je consulte qui relancer
    Alors "Kiabi SAS" est à relancer : appel manqué du 26/11/2026 à 14h00

  Scénario: Un appel manqué reste à relancer quand le suivi est recalculé ensuite
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et nous sommes le 20/11/2026 à 10h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 20/11/2026 à 9h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 26/11/2026 à 14h00
    Et nous sommes le 27/11/2026 à 10h00
    Et j'ai marqué cet appel manqué
    Quand le suivi des organisations est recalculé
    Et je consulte qui relancer
    Alors "Kiabi SAS" est à relancer : appel manqué du 26/11/2026 à 14h00

  Scénario: Un appel manqué avant mon dernier échange n'est plus à relancer
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et nous sommes le 25/11/2026 à 10h00
    Et j'ai planifié un appel avec "Ada Lovelace" le 26/11/2026 à 14h00
    Et nous sommes le 27/11/2026 à 10h00
    Et j'ai marqué cet appel manqué
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 27/11/2026 à 9h00
    Quand je consulte qui relancer
    Alors "Kiabi SAS" n'est pas à relancer

  Scénario: Les appels manqués d'abord, puis les organisations les plus silencieuses
    Soit l'organisation "Kiabi SAS" fait partie de mes organisations
    Et le contact "Ada Lovelace" de "Kiabi SAS"
    Et l'organisation "Globex" fait partie de mes organisations
    Et le contact "Grace Hopper" de "Globex"
    Et j'ai noté un appel envoyé à "Nicolas Bonnet" le 10/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Grace Hopper" le 01/11/2026 à 9h00
    Et j'ai noté un appel envoyé à "Ada Lovelace" le 26/11/2026 à 14h00 qui n'a pas abouti
    Quand je consulte qui relancer
    Alors je relance dans cet ordre :
      | Kiabi SAS |
      | Globex    |
      | Safran SA |

  Scénario: Une autre durée de silence
    Soit j'ai noté un appel envoyé à "Nicolas Bonnet" le 17/11/2026 à 9h00
    Quand je consulte qui relancer après 7 jours de silence
    Alors le seuil est de 7 jours
    Et "Safran SA" est à relancer, silencieuse depuis 10 jours
