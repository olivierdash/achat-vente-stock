// Formatage d'affichage : on travaille sur la chaîne, pas sur un nombre flottant.
const formateurEntier = new Intl.NumberFormat('fr-FR', { useGrouping: true })

export function formatMontant(texte: string | number | null | undefined): string {
  if (texte === null || texte === undefined || texte === '') return '—'
  const s = String(texte).trim()
  if (!/^-?\d+(\.\d+)?$/.test(s)) return s
  const negatif = s.startsWith('-')
  const [entierRaw, decRaw = ''] = s.replace('-', '').split('.')
  const dec = decRaw.slice(0, 2).padEnd(2, '0')
  const entier = formateurEntier.format(Number(entierRaw))
  const nombre = dec === '00' ? entier : `${entier},${dec}`
  return `${negatif ? '−' : ''}${nombre} Ar`
}

export function formatQuantite(texte: string | number | null | undefined, unite?: string): string {
  if (texte === null || texte === undefined || texte === '') return '—'
  const s = String(texte).trim()
  if (!/^-?\d+(\.\d+)?$/.test(s)) return s
  const n = s.includes('.') ? s.replace(/0+$/, '').replace(/\.$/, '') : s
  return unite ? `${n} ${unite}` : n
}

export function formatDate(texte: string | null | undefined): string {
  if (!texte) return '—'
  const d = new Date(texte.replace(' ', 'T'))
  if (Number.isNaN(d.getTime())) return texte
  return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

export function formatDateHeure(texte: string | null | undefined): string {
  if (!texte) return '—'
  const d = new Date(texte.replace(' ', 'T'))
  if (Number.isNaN(d.getTime())) return texte
  return d.toLocaleString('fr-FR', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  })
}