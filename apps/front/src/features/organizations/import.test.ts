import { describe, expect, it } from 'vitest'
import { readImport } from './import'
import { emptyStartProspecting } from './schema'

const fileOf = (text: string) => new TextEncoder().encode(text).buffer

describe('readImport', () => {
  it('reads each line of the file as an organization to start prospecting, under the form’s labels', () => {
    const acme = emptyStartProspecting()
    acme.legalIdentity.corporateName = 'Acme'

    expect(readImport(fileOf('Raison sociale\nAcme'))).toEqual({
      kind: 'rows',
      rows: [{ line: 2, organization: acme, error: null }],
    })
  })

  it('fills each field of the form from the column of the same label', () => {
    const file = fileOf(
      [
        'Raison sociale;Forme juridique;Type;SIRET;E-mail;Téléphone;Pays de la langue;Liens;Site web;Rue;Code postal;Ville;Pays;Observations',
        'Acme;SAS;ESN;73282932000074;contact@acme.test;03 88 11 22 33;Allemagne;"https://linkedin.com/company/acme https://acme.example/jobs";acme.test;12 rue du Dôme;67000;Strasbourg;France;Rencontrée au salon',
      ].join('\n'),
    )

    expect(readImport(file)).toEqual({
      kind: 'rows',
      rows: [
        {
          line: 2,
          organization: {
            legalIdentity: { corporateName: 'Acme', form: 'SAS', type: 'ESN', siret: '73282932000074' },
            contactDetails: {
              email: 'contact@acme.test',
              phoneNumber: '03 88 11 22 33',
              language: 'DE',
              links: ['https://linkedin.com/company/acme', 'https://acme.example/jobs'],
              website: 'acme.test',
            },
            address: { street: '12 rue du Dôme', postalCode: '67000', city: 'Strasbourg', country: 'FR' },
            observations: 'Rencontrée au salon',
            holding: null,
          },
          error: null,
        },
      ],
    })
  })

  it('finds a column whatever the capitals and the spaces around its label, and leaves out the others', () => {
    const acme = emptyStartProspecting()
    acme.legalIdentity.corporateName = 'Acme'
    acme.address.city = 'Lyon'

    expect(readImport(fileOf(' raison SOCIALE ;Secteur;VILLE\nAcme;Industrie;Lyon'))).toEqual({
      kind: 'rows',
      rows: [{ line: 2, organization: acme, error: null }],
    })
  })

  it('refuses a line without a corporate name, the only column required', () => {
    const withoutName = emptyStartProspecting()
    withoutName.address.city = 'Lyon'

    expect(readImport(fileOf('Raison sociale,Ville\n ,Lyon'))).toEqual({
      kind: 'rows',
      rows: [
        {
          line: 2,
          organization: withoutName,
          error: { column: 'Raison sociale', message: 'Ce champ est obligatoire.' },
        },
      ],
    })
  })

  it('refuses a line that the form would refuse, by the column and the form’s reason', () => {
    const read = readImport(fileOf('Raison sociale,E-mail\nAcme,contact@'))

    expect(read.kind === 'rows' && read.rows[0]?.error).toEqual({
      column: 'E-mail',
      message: 'Adresse e-mail invalide.',
    })
  })

  it('refuses a line whose country the list of countries lacks', () => {
    const read = readImport(fileOf('Raison sociale,Pays\nAcme,Atlantide'))

    expect(read.kind === 'rows' && read.rows[0]?.error).toEqual({
      column: 'Pays',
      message: 'Pays inconnu : « Atlantide ».',
    })
  })

  it('refuses a line whose language country the list of countries lacks', () => {
    const read = readImport(fileOf('Raison sociale,Pays de la langue\nAcme,Atlantide'))

    expect(read.kind === 'rows' && read.rows[0]?.error).toEqual({
      column: 'Pays de la langue',
      message: 'Pays inconnu : « Atlantide ».',
    })
  })

  it('takes a line whose countries are blank', () => {
    const read = readImport(fileOf('Raison sociale,Pays,Pays de la langue\nAcme,,'))

    expect(read.kind === 'rows' && read.rows[0]?.error).toBeNull()
  })

  it('finds a file unreadable when its first line names no « Raison sociale » column', () => {
    expect(readImport(fileOf('Nom,Ville\nAcme,Lyon'))).toEqual({ kind: 'unreadable' })
  })

  it('finds a file unreadable when no line follows the first one', () => {
    expect(readImport(fileOf('Raison sociale,Ville\n'))).toEqual({ kind: 'unreadable' })
  })

  it('refuses a file of more than 1 000 lines under the first one', () => {
    const lines = Array.from({ length: 1_001 }, (_, index) => `Organisation ${index}`)

    expect(readImport(fileOf(['Raison sociale', ...lines].join('\n')))).toEqual({ kind: 'tooManyRows' })
  })

  it('takes a file of 1 000 lines under the first one', () => {
    const lines = Array.from({ length: 1_000 }, (_, index) => `Organisation ${index}`)
    const read = readImport(fileOf(['Raison sociale', ...lines].join('\n')))

    expect(read.kind === 'rows' && read.rows).toHaveLength(1_000)
  })

  it('reads a file that is not UTF-8 as Windows-1252, as a spreadsheet in French saves it by default', () => {
    const windows1252 = Uint8Array.from('Raison sociale\nSociété Générale', (character) =>
      character.charCodeAt(0),
    )
    const read = readImport(windows1252.buffer)

    expect(read.kind === 'rows' && read.rows[0]?.organization.legalIdentity.corporateName).toBe(
      'Société Générale',
    )
  })

  it('numbers each line as a spreadsheet does, the first one naming the columns', () => {
    const read = readImport(fileOf('Raison sociale\nAcme\nGlobex\nInitech'))

    expect(read.kind === 'rows' && read.rows.map(({ line }) => line)).toEqual([2, 3, 4])
  })

  it('reads no link in a blank « Liens » cell', () => {
    const read = readImport(fileOf('Raison sociale,Liens\nAcme, '))

    expect(read.kind === 'rows' && read.rows[0]?.organization.contactDetails.links).toEqual([])
  })
})
