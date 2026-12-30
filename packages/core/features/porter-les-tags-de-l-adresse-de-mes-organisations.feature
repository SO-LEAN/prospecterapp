# language: fr
@Campaigns/RecordOrganizationFacts @LocateAgain
Fonctionnalité: Les tags géographiques
  En tant que prospecteur
  Je veux que mes organisations et leurs contacts portent tout seuls la grande ville des alentours, le département et la région de leur adresse
  Afin de cibler par exemple « #LINKEDIN #STRASBOURG #IT_SERVICES_FIRM »

  Contexte:
    Soit le géocodeur connaît les communes :
      | lieu                   | commune |
      | Strasbourg             | 67482   |
      | Illkirch-Graffenstaden | 67218   |
      | Boulogne-Billancourt   | 92012   |
      | Paris                  | 75102   |
      | Toulouse               | 31555   |
      | Wissembourg            | 67544   |
      | Lyon                   | 69382   |
    Et l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"
    Et les tags calculés ont été reconstruits

  Scénario: Une organisation en banlieue prend le nom de la grande ville
    Quand je déménage "ACME" au "12 rue de la Haye, 67400 Illkirch-Graffenstaden"
    Alors "ACME" est située "#STRASBOURG #67 #GRAND_EST"
    Et "Ada Lovelace" porte "#STRASBOURG #67 #GRAND_EST"

  Scénario: La banlieue parisienne, c'est Paris
    Quand je déménage "ACME" au "1 place Bernard Palissy, 92100 Boulogne-Billancourt"
    Alors "ACME" est située "#PARIS #92 #ILE_DE_FRANCE"

  Scénario: Déménager change les tags
    Soit "ACME" est située à Illkirch-Graffenstaden
    Quand je déménage "ACME" au "1 place du Capitole, 31000 Toulouse"
    Alors "Ada Lovelace" porte "#TOULOUSE #31 #OCCITANIE"
    Et "Ada Lovelace" ne porte plus "#STRASBOURG"

  Scénario: Un contact de deux organisations porte les tags des deux
    Soit "ACME" est située à Strasbourg
    Et l'organisation "Globex" appartient à "SOLEAN IT", située à Paris
    Quand je rattache le contact "Ada Lovelace" à "Globex"
    Alors "Ada Lovelace" porte "#STRASBOURG" et "#PARIS"
    Et "Ada Lovelace" porte "#STRASBOURG", hérité de l'adresse de "ACME"

  Scénario: Une adresse que le géocodeur ne trouve pas ne donne aucun tag géographique
    Soit "ACME" est située à Strasbourg
    Quand je déménage "ACME" au "nulle part"
    Alors "ACME" n'a aucun tag géographique
    Et "Ada Lovelace" ne porte plus "#STRASBOURG"

  Scénario: Une adresse hors de France ne donne aucun tag géographique
    Quand je déménage "ACME" au "Grand-Place 1, 1000 Bruxelles, BE"
    Alors "ACME" n'a aucun tag géographique

  Scénario: Une adresse d'un autre pays ne donne aucun tag géographique, même si le géocodeur la trouve en France
    Soit le géocodeur trouve "Rue de la Loi 16" à Nantes (44109)
    Quand je déménage "ACME" au "Rue de la Loi 16, 1000 Bruxelles, BE"
    Alors "ACME" n'a aucun tag géographique

  Scénario: Une adresse d'outre-mer est française
    Soit le géocodeur connaît les communes :
      | lieu           | commune |
      | Fort-de-France | 97209   |
    Quand je déménage "ACME" au "Rue Victor Hugo, 97200 Fort-de-France, MQ"
    Alors "ACME" est située "#FORT_DE_FRANCE #972 #MARTINIQUE"

  Scénario: Hors d'une grande aire, seuls le département et la région
    Quand je déménage "ACME" au "1 place du Marché aux Choux, 67160 Wissembourg"
    Alors "ACME" est située "#67 #GRAND_EST"

  Scénario: Un arrondissement de Paris, Lyon ou Marseille est sa ville
    Quand je déménage "ACME" au "1 place Bellecour, 69002 Lyon"
    Alors "ACME" est située "#LYON #69 #AUVERGNE_RHONE_ALPES"

  Scénario: Une commune fusionnée depuis garde ses tags
    Soit "ACME" a été géocodée à Saint-Thibaut (02695), commune fusionnée depuis 2020
    Quand les tags calculés sont reconstruits
    Alors "ACME" est située "#REIMS #02 #HAUTS_DE_FRANCE"

  Scénario: Les tags géographiques se reconstruisent
    Soit "ACME" est située à Strasbourg
    Et les tags calculés de "SOLEAN IT" ont été perdus
    Quand les tags calculés sont reconstruits
    Alors "Ada Lovelace" porte "#STRASBOURG #67 #GRAND_EST"

  Scénario: Un fait gardé avant d'être enrichi l'est par la reconstruction, à la même révision
    Soit "ACME" est située à Strasbourg
    Et Campaigns garde le fait de "ACME" à sa révision, sans sa commune
    Quand les tags calculés sont reconstruits
    Alors "ACME" est située "#STRASBOURG #67 #GRAND_EST"
    Et "Ada Lovelace" porte "#STRASBOURG #67 #GRAND_EST"

  Scénario: Au fil de l'eau, un fait délivré une fois de plus ne remplace pas celui gardé à sa révision
    Soit "ACME" est située à Strasbourg
    Et Campaigns garde le fait de "ACME" à sa révision, sans sa commune
    Quand le dernier fait de "ACME" est délivré une fois de plus
    Alors "ACME" n'a aucun tag géographique

  Scénario: Une reconstruction ne rend pas une organisation dont Campaigns garde le fait terminal
    Soit "ACME" est située à Strasbourg
    Et Campaigns garde le fait terminal de "ACME", reçu pendant la reconstruction
    Quand les tags calculés sont reconstruits
    Alors "ACME" n'a aucun tag géographique
    Et "Ada Lovelace" ne porte plus "#STRASBOURG"

  Scénario: Une organisation située avant que son code commune soit gardé le reçoit, une fois
    Soit "ACME" a été située à Strasbourg sans son code commune
    Quand les organisations situées sans code commune sont géocodées à nouveau
    Alors "ACME" est située "#STRASBOURG #67 #GRAND_EST"
    Et "Ada Lovelace" porte "#STRASBOURG #67 #GRAND_EST"
    Quand les organisations situées sans code commune sont géocodées à nouveau
    Alors aucune organisation n'a été géocodée à nouveau

  Scénario: Une organisation qui a son code commune ne le reçoit pas à nouveau
    Soit "ACME" est située à Strasbourg
    Et le géocodeur trouve "Strasbourg" à Toulouse (31555)
    Quand "ACME" est géocodée à nouveau
    Alors "ACME" est située "#STRASBOURG #67 #GRAND_EST"

  Scénario: Les tags géographiques de mes organisations sont ceux de mon compte, à chercher
    Soit "ACME" est située à Strasbourg
    Et l'organisation "Globex" appartient à "SOLEAN IT", située à Toulouse
    Alors les tags automatiques de mon compte sont "#EMAIL #PHONE #SMS #LINKEDIN #NEVER_CONTACTED #CONTACTED #IN_CONVERSATION #31 #67 #GRAND_EST #OCCITANIE #STRASBOURG #TOULOUSE"

  Scénario: Les tags géographiques de mes organisations sont proposés à part, pour chercher mes organisations
    Soit "ACME" est située à Strasbourg
    Et l'organisation "Globex" appartient à "SOLEAN IT", située à Toulouse
    Alors les tags géographiques de mon compte sont "#31 #67 #GRAND_EST #OCCITANIE #STRASBOURG #TOULOUSE"

  Scénario: Deux organisations au même endroit en proposent les tags une fois, aussi pour chercher mes organisations
    Soit "ACME" est située à Strasbourg
    Et l'organisation "Globex" appartient à "SOLEAN IT", située à Strasbourg
    Alors les tags géographiques de mon compte sont "#67 #GRAND_EST #STRASBOURG"
    Et les tags automatiques proposés pour chercher mes organisations sont "#NEVER_CONTACTED #CONTACTED #IN_CONVERSATION #CUSTOMER #67 #GRAND_EST #STRASBOURG"

  Scénario: Je trouve mes contacts par la grande ville de leurs organisations
    Soit "ACME" est située à Strasbourg
    Et l'organisation "Globex" appartient à "SOLEAN IT", située à Paris
    Et le contact "Grace Hopper" de "Globex"
    Et les tags calculés ont été reconstruits
    Quand je cherche mes contacts tagués "#STRASBOURG #67"
    Alors la liste des contacts affiche :
      | prénom | nom      |
      | Ada    | Lovelace |

  Scénario: Le nom d'une grande aire est un tag automatique
    Quand je tague "ACME" avec "#STRASBOURG"
    Alors c'est refusé : "The tag #STRASBOURG is set automatically"
