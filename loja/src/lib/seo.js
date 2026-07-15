/**
 * Utilitários de SEO para o Arquivo.
 * Manipula document.title e meta tags dinamicamente.
 * Para SSR completo, migrar para Nuxt (useHead nativo).
 */

const APP_NAME = import.meta.env.VITE_APP_NAME ?? 'Marketplace'
// No browser, window.location.origin sempre resolve; o fallback '' (URLs
// relativas) cobre apenas contextos sem window (ex.: SSR/pre-render).
const BASE_URL = (typeof window !== 'undefined' && window.location?.origin) || ''

/**
 * Define título e meta tags da página atual.
 * @param {{ title, description, image, url, type }} opts
 */
export function useSeo(opts = {}) {
  const title       = opts.title ? `${opts.title} — ${APP_NAME}` : APP_NAME
  const description = opts.description ?? 'Marketplace de peças originais autenticadas. Moda de marca com procedência garantida.'
  const image       = opts.image ?? `${BASE_URL}/og-default.jpg`
  const url         = opts.url   ?? window.location.href
  const type        = opts.type  ?? 'website'

  // title
  document.title = title

  // Função auxiliar para setar/criar meta
  const setMeta = (attr, value, content) => {
    let el = document.querySelector(`meta[${attr}="${value}"]`)
    if (!el) {
      el = document.createElement('meta')
      el.setAttribute(attr, value)
      document.head.appendChild(el)
    }
    el.setAttribute('content', content)
  }

  setMeta('name', 'description',        description)
  setMeta('property', 'og:title',       title)
  setMeta('property', 'og:description', description)
  setMeta('property', 'og:image',       image)
  setMeta('property', 'og:url',         url)
  setMeta('property', 'og:type',        type)
  setMeta('name', 'twitter:card',       'summary_large_image')
  setMeta('name', 'twitter:title',      title)
  setMeta('name', 'twitter:description', description)
  setMeta('name', 'twitter:image',      image)

  // Canonical
  let canonical = document.querySelector('link[rel="canonical"]')
  if (!canonical) {
    canonical = document.createElement('link')
    canonical.setAttribute('rel', 'canonical')
    document.head.appendChild(canonical)
  }
  canonical.setAttribute('href', url)
}

/**
 * Injeta JSON-LD de Product (schema.org) para PDP.
 */
export function injectProductSchema(product) {
  removeSchema('product-schema')
  if (!product) return

  const schema = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name:        product.title,
    description: product.description ?? '',
    image:       product.images?.map(i => i.url) ?? (product.cover_image ? [product.cover_image] : []),
    brand: {
      '@type': 'Brand',
      name: product.brand?.name ?? '',
    },
    offers: {
      '@type':         'Offer',
      price:           (product.price / 100).toFixed(2),
      priceCurrency:   'BRL',
      availability:    product.status === 'active'
        ? 'https://schema.org/InStock'
        : 'https://schema.org/OutOfStock',
      seller: {
        '@type': 'Organization',
        name: product.seller?.store_name ?? '',
      },
      url: window.location.href,
    },
    ...(product.authenticity_status === 'verified' ? {
      additionalProperty: [{
        '@type': 'PropertyValue',
        name:  'Autenticidade',
        value: 'Verificado por Mercatino',
      }],
    } : {}),
  }

  const script = document.createElement('script')
  script.type = 'application/ld+json'
  script.id   = 'product-schema'
  script.textContent = JSON.stringify(schema)
  document.head.appendChild(script)
}

/**
 * Injeta JSON-LD de BreadcrumbList.
 */
export function injectBreadcrumbSchema(items) {
  removeSchema('breadcrumb-schema')
  if (!items?.length) return

  const schema = {
    '@context': 'https://schema.org',
    '@type': 'BreadcrumbList',
    itemListElement: items.map((item, i) => ({
      '@type':    'ListItem',
      position:   i + 1,
      name:       item.label,
      item:       item.url ? `${BASE_URL}${item.url}` : undefined,
    })),
  }

  const script = document.createElement('script')
  script.type = 'application/ld+json'
  script.id   = 'breadcrumb-schema'
  script.textContent = JSON.stringify(schema)
  document.head.appendChild(script)
}

function removeSchema(id) {
  document.getElementById(id)?.remove()
}
