type Section = { to: string; label: (typeof MAIN_ENTRIES)[number]['label'] | 'nav.settings' }
const SECTIONS: Section[] = [...MAIN_ENTRIES, { to: '/settings', label: 'nav.settings' }]
