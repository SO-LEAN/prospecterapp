# language: fr
@SignUpMyOrganization @ConfirmMySignUp @ConsultMySignUp
Fonctionnalité: S'inscrire en autonomie
  En tant qu'organisation qui découvre Prospecter
  Je veux m'inscrire seule, puis confirmer mon e-mail
  Afin que mon inscription soit validée et mon compte ouvert

  Scénario: Mon inscription confirmée attend sa validation, sans ouvrir de compte
    Soit j'ai inscrit mon organisation :
      | raison sociale | Atelier Martin |
    Quand je confirme mon inscription
    Alors mon inscription attend sa validation :
      | raison sociale | Atelier Martin |
    Et aucun compte n'est ouvert
    Et mon inscription a publié « SignUpConfirmed », sans membre, pour le compte qu'elle ouvrira

  Scénario: Confirmer une seconde fois ne change rien
    Soit j'ai inscrit mon organisation :
      | raison sociale | Atelier Martin |
    Et je confirme mon inscription
    Quand je confirme mon inscription
    Alors mon inscription attend sa validation :
      | raison sociale | Atelier Martin |
    Et l'événement « SignUpConfirmed » n'est publié qu'une fois

  Scénario: Une inscription inconnue ne se confirme pas
    Quand je confirme l'inscription "019b0000-0000-7000-8000-000000000395"
    Alors c'est refusé : "Sign-up 019b0000-0000-7000-8000-000000000395 not found"

  Scénario: Sans confirmation, mon inscription n'attend pas de validation
    Quand j'inscris mon organisation :
      | raison sociale  | Atelier Martin |
      | forme juridique | SARL           |
    Alors mon inscription attend la confirmation de mon e-mail :
      | raison sociale  | Atelier Martin |
      | forme juridique | SARL           |
    Et aucun compte n'est ouvert
    Et mon inscription a publié « OrganizationSignedUp », sans membre, pour le compte qu'elle ouvrira

  Scénario: Une organisation sans raison sociale ne s'inscrit pas
    Quand j'inscris mon organisation :
      | forme juridique | SARL |
    Alors c'est refusé : "A sign-up needs its organization's corporate name"
