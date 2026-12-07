# language: fr
@ConsultOrganizationsOfContacts
Fonctionnalité: Consulter les organisations de mes contacts
  En tant que prospecteur
  Je veux voir d'un coup les organisations de plusieurs contacts
  Afin qu'une liste de contacts nomme l'organisation de chacun

  Contexte:
    Soit l'organisation "SOLEAN IT" qui utilise Prospecter
    Et l'organisation "ACME" appartient à "SOLEAN IT"
    Et l'organisation "Globex" appartient à "SOLEAN IT"
    Et le contact "Ada Lovelace" de "ACME"
    Et le contact "Alan Turing" de "ACME" est aussi contact de "Globex"
    Et je suis connecté en tant que prospecteur de "SOLEAN IT"

  Scénario: Chaque contact vient avec ses organisations
    Quand je consulte les organisations de mes contacts :
      | Ada Lovelace |
      | Alan Turing  |
    Alors je vois les organisations de mes contacts :
      | contact      | organisations |
      | Ada Lovelace | ACME          |
      | Alan Turing  | ACME, Globex  |

  Scénario: Le contact d'un autre compte n'a aucune organisation pour moi
    Soit l'organisation "Concurrent" qui utilise Prospecter
    Et l'organisation "Initech" appartient à "Concurrent"
    Et le contact "Grace Hopper" de "Initech"
    Quand je consulte les organisations de mes contacts :
      | Grace Hopper |
    Alors je vois les organisations de mes contacts :
      | contact      | organisations |
      | Grace Hopper |               |

  Scénario: Chaque organisation vient avec son logo, pour qu'une liste la reconnaisse d'un coup d'œil
    Soit l'organisation "Initech" fait partie de mes organisations avec :
      | logo | initech.png |
    Et le contact "Grace Hopper" de "Initech"
    Quand je consulte les organisations de mes contacts :
      | Grace Hopper |
      | Ada Lovelace |
    Alors leurs organisations ont pour logos :
      | organisation | logo        |
      | Initech      | initech.png |
      | ACME         | aucun       |

  Scénario: Chaque organisation vient avec son code postal et sa ville, pour situer les vacances scolaires de sa zone
    Soit l'organisation "Initech" fait partie de mes organisations avec :
      | code postal | 69002 |
      | ville       | Lyon  |
      | pays        | FR    |
    Et le contact "Grace Hopper" de "Initech"
    Quand je consulte les organisations de mes contacts :
      | Grace Hopper |
      | Ada Lovelace |
    Alors leurs organisations sont situées :
      | organisation | code postal | ville | pays |
      | Initech      | 69002       | Lyon  | FR   |
      | ACME         |             |       |      |
