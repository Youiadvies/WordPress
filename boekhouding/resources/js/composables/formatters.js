export function formatBedrag(waarde) {
    return new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(waarde ?? 0)
}

export function formatDatum(datum) {
    if (!datum) return ''
    return new Intl.DateTimeFormat('nl-NL', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(datum))
}

export const btwOpties = [
    { label: '21% (hoog tarief)', value: '21' },
    { label: '9% (laag tarief)', value: '9' },
    { label: '0% (vrijgesteld)', value: '0' },
]

export const transactieCategorieen = [
    'Kantoorkosten', 'Reiskosten', 'Marketing', 'Software', 'Hardware',
    'Personeelskosten', 'Inkoop', 'Verzekering', 'Belasting', 'Overig',
]
