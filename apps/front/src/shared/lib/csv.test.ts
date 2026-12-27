import { describe, expect, it } from 'vitest'
import { readCsv } from './csv'

describe('readCsv', () => {
  it('splits each line into its fields at the commas', () => {
    expect(readCsv('Raison sociale,Ville\nAcme,Lyon')).toEqual([
      ['Raison sociale', 'Ville'],
      ['Acme', 'Lyon'],
    ])
  })

  it('splits at the semicolons when the first line holds more of them than commas, as a French spreadsheet writes', () => {
    expect(readCsv('Raison sociale;Ville\nAcme, Lyon;Lyon')).toEqual([
      ['Raison sociale', 'Ville'],
      ['Acme, Lyon', 'Lyon'],
    ])
  })

  it('keeps a separator that a quoted field holds', () => {
    expect(readCsv('Raison sociale,Ville\n"Dupont, Durand et fils",Lyon')).toEqual([
      ['Raison sociale', 'Ville'],
      ['Dupont, Durand et fils', 'Lyon'],
    ])
  })

  it('reads two quotes in a quoted field as one quote', () => {
    expect(readCsv('Raison sociale\n"Le ""Petit"" Atelier"')).toEqual([
      ['Raison sociale'],
      ['Le "Petit" Atelier'],
    ])
  })

  it('keeps a line break that a quoted field holds', () => {
    expect(readCsv('Liens\n"https://acme.test\nhttps://acme.example"')).toEqual([
      ['Liens'],
      ['https://acme.test\nhttps://acme.example'],
    ])
  })

  it('ends a line at a carriage return and a line feed, as a spreadsheet on Windows writes', () => {
    expect(readCsv('Raison sociale,Ville\r\nAcme,Lyon\r\nGlobex,Metz')).toEqual([
      ['Raison sociale', 'Ville'],
      ['Acme', 'Lyon'],
      ['Globex', 'Metz'],
    ])
  })

  it('leaves out the blank lines, the last line break included', () => {
    expect(readCsv('Raison sociale\n\nAcme\n')).toEqual([['Raison sociale'], ['Acme']])
  })
})
