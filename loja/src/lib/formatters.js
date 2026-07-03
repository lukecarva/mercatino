/**
 * Formata valor em centavos para BRL: 42000 → "R$ 420,00"
 */
export function formatCurrency(cents) {
  if (cents == null) return '—'
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  }).format(cents / 100)
}

/**
 * Formata data ISO para exibição: "2024-03-15" → "15 mar. 2024"
 */
export function formatDate(iso, opts = {}) {
  if (!iso) return '—'
  return new Intl.DateTimeFormat('pt-BR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    ...opts,
  }).format(new Date(iso))
}

/**
 * Formata data relativa: "há 2 dias"
 */
export function formatRelativeDate(iso) {
  if (!iso) return '—'
  const diff = Date.now() - new Date(iso).getTime()
  const rtf = new Intl.RelativeTimeFormat('pt-BR', { numeric: 'auto' })
  const minutes = Math.round(diff / 60000)
  if (Math.abs(minutes) < 60) return rtf.format(-minutes, 'minute')
  const hours = Math.round(diff / 3600000)
  if (Math.abs(hours) < 24) return rtf.format(-hours, 'hour')
  const days = Math.round(diff / 86400000)
  if (Math.abs(days) < 30) return rtf.format(-days, 'day')
  return formatDate(iso)
}

/**
 * Converte tamanho entre sistemas: value='M', from='BR', to='EU'
 * Tabela simplificada — expandir conforme catálogo real.
 */
const SIZE_TABLE = {
  // roupas femininas (BR → EU → US)
  '34': { BR: '34', EU: '34', US: 'XS' },
  '36': { BR: '36', EU: '36', US: 'S' },
  '38': { BR: '38', EU: '38', US: 'M' },
  '40': { BR: '40', EU: '40', US: 'L' },
  '42': { BR: '42', EU: '42', US: 'XL' },
  '44': { BR: '44', EU: '44', US: 'XXL' },
  // genérico
  'XS': { BR: 'PP', EU: 'XS', US: 'XS' },
  'PP': { BR: 'PP', EU: 'XS', US: 'XS' },
  'P':  { BR: 'P',  EU: 'S',  US: 'S' },
  'M':  { BR: 'M',  EU: 'M',  US: 'M' },
  'G':  { BR: 'G',  EU: 'L',  US: 'L' },
  'GG': { BR: 'GG', EU: 'XL', US: 'XL' },
  'XG': { BR: 'XG', EU: 'XXL', US: 'XXL' },
}

export function convertSize(value, to = 'BR') {
  if (!value) return value
  const row = SIZE_TABLE[String(value).toUpperCase()] || SIZE_TABLE[value]
  return row ? row[to] ?? value : value
}

/**
 * Gera código de lote a partir de um ID: 4821 → "#AR-04821"
 */
export function formatLotCode(id) {
  if (!id) return ''
  return `#AR-${String(id).padStart(5, '0')}`
}
