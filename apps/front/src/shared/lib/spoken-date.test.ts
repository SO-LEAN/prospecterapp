import { describe, expect, it } from 'vitest'
import { readSpokenDate } from './spoken-date'

/** Wednesday 25 November 2026, 15:00, in the browser's time zone. */
const WEDNESDAY = new Date('2026-11-25T15:00')

describe('a date as it is said', () => {
  it.each([
    ['tomorrow', 'demain', '2026-11-26'],
    ['today', 'aujourd’hui', '2026-11-25'],
    ['today, with a straight apostrophe', "aujourd'hui", '2026-11-25'],
    ['the day after tomorrow', 'après-demain', '2026-11-27'],
    ['yesterday', 'hier', '2026-11-24'],
    ['the day before yesterday', 'avant-hier', '2026-11-23'],
  ])('reads %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['hours and minutes', 'demain 14h30', '14:30'],
    ['hours alone', 'demain 9h', '09:00'],
    ['hours and minutes written with a colon', 'demain 9:05', '09:05'],
  ])('reads the time in %s', (_what, text, time) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day: '2026-11-26', time })
  })

  it.each([
    ['an hour past the day', 'demain 24h'],
    ['minutes past the hour', 'demain 10h60'],
  ])('understands no time with %s', (_what, text) => {
    expect(readSpokenDate(text, WEDNESDAY)).toBeNull()
  })

  it.each([
    ['its short name', 'jeu', '2026-11-26'],
    ['its whole name', 'lundi', '2026-11-30'],
    ['its abbreviation', 'ven.', '2026-11-27'],
    ["today's name, as next week's", 'mercredi', '2026-12-02'],
  ])('reads the next day of a week by %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['its short name', 'jeu', '2026-11-19'],
    ['its whole name', 'lundi', '2026-11-23'],
    ['the name of the day before today', 'mardi', '2026-11-24'],
    ['the name of the day after today', 'jeudi', '2026-11-19'],
    ["today's name, as last week's", 'mercredi', '2026-11-18'],
    ['the name of a Sunday', 'dimanche', '2026-11-22'],
  ])('reads a weekday as the last one by %s, towards the past', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY, 'past')).toEqual({ day, time: null })
  })

  it.each([
    ['dimanche', '2026-11-29'],
    ['mar', '2026-12-01'],
    ['sam', '2026-11-28'],
  ])('reads every day of a week: %s', (text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['1 janv', '2027-01-01'],
    ['1 fev', '2027-02-01'],
    ['1 mars', '2027-03-01'],
    ['1 avr', '2027-04-01'],
    ['1 mai', '2027-05-01'],
    ['1 juin', '2027-06-01'],
    ['1 juil', '2027-07-01'],
    ['1 aout', '2027-08-01'],
    ['1 sept', '2027-09-01'],
    ['1 oct', '2027-10-01'],
    ['1 nov', '2027-11-01'],
    ['1 dec', '2026-12-01'],
  ])('reads every month by its name: %s', (text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['jeu 10h', '2026-11-26'],
    ['ven. 10h', '2026-11-27'],
  ])('reads the next day of a week at a time: %s', (text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: '10:00' })
  })

  it.each([
    ['dans 3 j', '2026-11-28'],
    ['dans 3 jours', '2026-11-28'],
    ['dans 1 jour', '2026-11-26'],
    ['dans 2 sem', '2026-12-09'],
    ['dans 2 semaines', '2026-12-09'],
    ['dans 1 mois', '2026-12-25'],
    ['dans 12 j', '2026-12-07'],
    ['dans 2 semaine', '2026-12-09'],
  ])('reads a delay from today: %s', (text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it('reads a delay in months up to the last day of a shorter month', () => {
    expect(readSpokenDate('dans 1 mois', new Date('2027-01-31T15:00'))).toEqual({
      day: '2027-02-28',
      time: null,
    })
  })

  it.each([
    ['its day and its month', '21/12', '2026-12-21'],
    ['a day already past this year, as next year’s', '1/11', '2027-11-01'],
    ['today', '25/11', '2026-11-25'],
    ['its year', '4/1/2028', '2028-01-04'],
    ['its year in two digits', '4/1/28', '2028-01-04'],
    ['the name of its month', '21 déc', '2026-12-21'],
    ['the whole name of its month', '21 décembre', '2026-12-21'],
    ['the name of its month and its year', '1 février 2028', '2028-02-01'],
    ['« le » before it', 'le 21/12', '2026-12-21'],
  ])('reads a date by %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['a day already past this year, as this year’s', '21/11', '2026-11-21'],
    ['a day still to come this year, as last year’s', '1/12', '2025-12-01'],
    ['today', '25/11', '2026-11-25'],
    ['the name of its month', '21 nov', '2026-11-21'],
    ['its year', '1/12/2027', '2027-12-01'],
  ])('reads a date towards the past by %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY, 'past')).toEqual({ day, time: null })
  })

  it.each([
    ['a day past the end of its month', '31/11'],
    ['a month past the year', '1/13'],
    ['a month unknown', '1 truc'],
    ['words before a date in digits', 'vers 21/12'],
    ['words before a date in words', 'vers 21 dec'],
    ['words after a date in words', '21 dec ou plus'],
    ['words before a delay', 'peut-etre dans 3 j'],
    ['words after a delay', 'dans 3 j ou plus'],
  ])('reads no date with %s', (_what, text) => {
    expect(readSpokenDate(text, WEDNESDAY)).toBeNull()
  })

  it('reads no day of a week in a letter or two', () => {
    expect(readSpokenDate('je', WEDNESDAY)).toBeNull()
  })

  it('reads a time alone as today’s', () => {
    expect(readSpokenDate('17h', WEDNESDAY)).toEqual({ day: '2026-11-25', time: '17:00' })
  })

  it.each(['bientôt', 'jeu bientôt', 'dans 2 ans', ''])('understands nothing in « %s »', (text) => {
    expect(readSpokenDate(text, WEDNESDAY)).toBeNull()
  })

  it('reads its words with several spaces between them', () => {
    expect(readSpokenDate('dans  2   sem', WEDNESDAY)).toEqual({ day: '2026-12-09', time: null })
  })

  it('reads it in capitals, between spaces', () => {
    expect(readSpokenDate('  APRÈS-DEMAIN ', WEDNESDAY)).toEqual({ day: '2026-11-27', time: null })
  })
})
