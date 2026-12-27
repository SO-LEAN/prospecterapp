const ESTABLISHMENT_PAGE = 'https://annuaire-entreprises.data.gouv.fr/etablissement/'

/** As INSEE writes it. */
export const spacedSiret = (siret: string) => siret.replace(/^(\d{3})(\d{3})(\d{3})(\d{5})$/, '$1 $2 $3 $4')

export const establishmentPage = (siret: string) => `${ESTABLISHMENT_PAGE}${siret}`
