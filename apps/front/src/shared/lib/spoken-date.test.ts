import { beforeEach, describe, expect, it } from 'vitest'
import { applyLanguage } from '@/shared/i18n/language'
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

describe('a date as it is said in English', () => {
  beforeEach(() => {
    applyLanguage('en')
  })

  it.each([
    ['tomorrow', 'tomorrow', '2026-11-26'],
    ['today', 'today', '2026-11-25'],
    ['yesterday', 'yesterday', '2026-11-24'],
    ['the day after tomorrow', 'the day after tomorrow', '2026-11-27'],
    ['the day before yesterday', 'the day before yesterday', '2026-11-23'],
  ])('reads %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['an hour of the afternoon', 'tomorrow 2pm', '14:00'],
    ['an hour of the morning', 'tomorrow 10am', '10:00'],
    ['hours and minutes of the afternoon', 'tomorrow 2:30pm', '14:30'],
    ['a space before pm', 'tomorrow 2:30 pm', '14:30'],
    ['midnight', 'tomorrow 12am', '00:00'],
    ['noon', 'tomorrow 12pm', '12:00'],
    ['a 24-hour clock', 'tomorrow 14:30', '14:30'],
  ])('reads the time in %s', (_what, text, time) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day: '2026-11-26', time })
  })

  it.each([
    ['an hour past 12 on a 12-hour clock', 'tomorrow 13pm'],
    ['an hour 0 on a 12-hour clock', 'tomorrow 0am'],
    ['minutes past the hour', 'tomorrow 10:60am'],
  ])('understands no time with %s', (_what, text) => {
    expect(readSpokenDate(text, WEDNESDAY)).toBeNull()
  })

  it.each([
    ['its short name', 'thu', '2026-11-26'],
    ['its whole name', 'monday', '2026-11-30'],
    ['its abbreviation', 'fri.', '2026-11-27'],
  ])('reads the next day of a week by %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it('reads the next day of a week at a time', () => {
    expect(readSpokenDate('thu 10am', WEDNESDAY)).toEqual({ day: '2026-11-26', time: '10:00' })
  })

  it.each([
    ['in 3 days', '2026-11-28'],
    ['in 1 day', '2026-11-26'],
    ['in 3 d', '2026-11-28'],
    ['in 2 weeks', '2026-12-09'],
    ['in 2 wks', '2026-12-09'],
    ['in 2 w', '2026-12-09'],
    ['in 1 month', '2026-12-25'],
    ['in 2 mo', '2027-01-25'],
  ])('reads a delay from today: %s', (text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['its month, then its day', '12/21', '2026-12-21'],
    ['a day already past this year, as next year’s', '11/1', '2027-11-01'],
    ['its year', '1/4/2028', '2028-01-04'],
    ['its year in two digits', '1/4/28', '2028-01-04'],
    ['the name of its month', 'dec 21', '2026-12-21'],
    ['the whole name of its month', 'december 21', '2026-12-21'],
    ['the name of its month and its year', 'february 1 2028', '2028-02-01'],
    ['the name of its month, its day and its year after a comma', 'feb 1, 2028', '2028-02-01'],
    ['« on » before it', 'on 12/21', '2026-12-21'],
  ])('reads a date by %s', (_what, text, day) => {
    expect(readSpokenDate(text, WEDNESDAY)).toEqual({ day, time: null })
  })

  it.each([
    ['a day past the end of its month', '11/31'],
    ['a month past the year', '13/1'],
    ['a French word', 'demain'],
    ['a French date in words', '21 déc'],
  ])('reads no date with %s', (_what, text) => {
    expect(readSpokenDate(text, WEDNESDAY)).toBeNull()
  })

  it('reads a time alone as today’s', () => {
    expect(readSpokenDate('5pm', WEDNESDAY)).toEqual({ day: '2026-11-25', time: '17:00' })
  })
})
