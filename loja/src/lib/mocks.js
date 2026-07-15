/**
 * Dados mock para visualização do front sem backend.
 */

const SELLER_A = { id: 1, store_name: 'Atelier São Paulo', slug: 'atelier-sp', is_verified: true, rating_avg: 4.9, sales_count: 312 }
const SELLER_B = { id: 2, store_name: 'Vintage Carioca',   slug: 'vintage-carioca',  is_verified: true, rating_avg: 4.7, sales_count: 148 }
const SELLER_C = { id: 3, store_name: 'Closet da Mari',    slug: 'closet-mari',      is_verified: false, rating_avg: 4.5, sales_count: 47 }

export const MOCK_PRODUCTS = [
  {
    id: 4821,
    slug: 'gucci-bolsa-marmont-22cm',
    title: 'Bolsa GG Marmont 22cm Matelassê',
    description: 'Bolsa Gucci GG Marmont em couro matelassê preto. Acabamento double G dourado. Alça ajustável. Acompanha dustbag e caixa originais. Adquirida em 2022 na Gucci Brasil, uso esporádico.',
    brand:    { id: 1, name: 'Gucci',        slug: 'gucci' },
    category: { id: 1, name: 'Bolsas',       slug: 'bolsas' },
    condition: 'like_new', size: null, color: 'Preto', material: 'Couro',
    price: 420000, original_price: 720000,
    authenticity_status: 'verified', authenticity_tier: 'expert',
    cover_image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=600&h=800&fit=crop',
    second_image: 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=600&h=800&fit=crop', alt: 'Bolsa Gucci Marmont frente' },
      { url: 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600&h=800&fit=crop', alt: 'Bolsa Gucci Marmont verso' },
      { url: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&h=800&fit=crop', alt: 'Bolsa Gucci Marmont detalhe' },
    ],
    attributes: [
      { key: 'width',  label: 'Largura',  value: '22 cm' },
      { key: 'height', label: 'Altura',   value: '13 cm' },
      { key: 'depth',  label: 'Largura',  value: '6 cm' },
      { key: 'year',   label: 'Coleção',  value: '2022' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 48,
    seller: SELLER_A,
  },
  {
    id: 4822,
    slug: 'louis-vuitton-neverfull-mm',
    title: 'Neverfull MM Damier Azur',
    description: 'Tote icônica da Louis Vuitton em canvas Damier Azur. Interior em alcantara rosé. Pouch removível incluso. Comprada em 2021 na LV Paris. Pequenas marcas de uso normal.',
    brand:    { id: 2, name: 'Louis Vuitton', slug: 'louis-vuitton' },
    category: { id: 1, name: 'Bolsas',        slug: 'bolsas' },
    condition: 'very_good', size: null, color: 'Azur/Rosé', material: 'Canvas',
    price: 680000, original_price: 1250000,
    authenticity_status: 'verified', authenticity_tier: 'expert',
    cover_image: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&h=800&fit=crop', alt: 'LV Neverfull frente' },
      { url: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=600&h=800&fit=crop', alt: 'LV Neverfull detalhe' },
    ],
    attributes: [
      { key: 'size',  label: 'Tamanho',   value: 'MM' },
      { key: 'year',  label: 'Coleção',   value: '2021' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 92,
    seller: SELLER_A,
  },
  {
    id: 4823,
    slug: 'nike-air-jordan-1-retro-chicago',
    title: 'Air Jordan 1 Retro High OG Chicago',
    description: 'Tênis Nike Air Jordan 1 Retro High OG na colorway Chicago (Bred). Deadstock, nunca usado, na caixa original com nota fiscal. Tamanho 42 BR / 10 US. Comprado na Nike SNKRS.',
    brand:    { id: 3, name: 'Nike', slug: 'nike' },
    category: { id: 2, name: 'Calçados', slug: 'calcados' },
    condition: 'new_tag', size: '42', color: 'Vermelho/Preto', material: 'Couro',
    price: 189000, original_price: 199000,
    authenticity_status: 'verified', authenticity_tier: 'authenticated',
    cover_image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&h=800&fit=crop',
    second_image: 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&h=800&fit=crop', alt: 'Air Jordan 1 Chicago lateral' },
      { url: 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=600&h=800&fit=crop', alt: 'Air Jordan 1 Chicago frente' },
    ],
    attributes: [
      { key: 'size_br', label: 'Tamanho BR', value: '42' },
      { key: 'size_us', label: 'Tamanho US', value: '10' },
      { key: 'size_eu', label: 'Tamanho EU', value: '43' },
    ],
    accepts_offer: false, status: 'active', favorites_count: 134,
    seller: SELLER_B,
  },
  {
    id: 4824,
    slug: 'prada-oculos-spr-57',
    title: 'Óculos de Sol SPR 57 Triângolo',
    description: 'Óculos Prada SPR 57YS em acetato preto com logo triângulo em metal dourado. Lente de proteção UV400. Inclui estojo, flanela e caixa originais. Usado apenas algumas vezes.',
    brand:    { id: 4, name: 'Prada', slug: 'prada' },
    category: { id: 3, name: 'Acessórios', slug: 'acessorios' },
    condition: 'like_new', size: null, color: 'Preto/Dourado', material: 'Acetato',
    price: 98000, original_price: 280000,
    authenticity_status: 'verified', authenticity_tier: 'authenticated',
    cover_image: 'https://images.unsplash.com/photo-1509695507497-903c140c43b0?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1509695507497-903c140c43b0?w=600&h=800&fit=crop', alt: 'Óculos Prada' },
    ],
    attributes: [
      { key: 'model',  label: 'Modelo',   value: 'SPR 57YS' },
      { key: 'lens',   label: 'Lente',    value: 'UV400 escura' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 21,
    seller: SELLER_A,
  },
  {
    id: 4825,
    slug: 'zara-blazer-oversized-camel',
    title: 'Blazer Oversized Camel — Edição Limitada',
    description: 'Blazer oversized Zara Studio em lã camel. Coleção outono/inverno 2023, esgotado online. Tamanho M, ombros largos, dois botões dourados. Lavagem a seco. Usado uma vez.',
    brand:    { id: 5, name: 'Zara', slug: 'zara' },
    category: { id: 4, name: 'Roupas', slug: 'roupas' },
    condition: 'new_tag', size: 'M', color: 'Camel', material: 'Lã',
    price: 32000, original_price: 59900,
    authenticity_status: 'na',
    cover_image: 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=600&h=800&fit=crop', alt: 'Blazer Zara camel' },
    ],
    attributes: [
      { key: 'size',     label: 'Tamanho', value: 'M' },
      { key: 'material', label: 'Material', value: '80% lã, 20% poliéster' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 17,
    seller: SELLER_C,
  },
  {
    id: 4826,
    slug: 'adidas-forum-84-low',
    title: 'Forum 84 Low "Cloud White Gum"',
    description: 'Adidas Forum 84 Low em couro branco com sola gum. Tamanho 39 BR. Comprado na Adidas oficial. Usado com cuidado, sem amassados ou manchas. Caixa original inclusa.',
    brand:    { id: 6, name: 'Adidas', slug: 'adidas' },
    category: { id: 2, name: 'Calçados', slug: 'calcados' },
    condition: 'like_new', size: '39', color: 'Branco/Gum', material: 'Couro',
    price: 64000, original_price: 79999,
    authenticity_status: 'verified', authenticity_tier: 'authenticated',
    cover_image: 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=600&h=800&fit=crop', alt: 'Adidas Forum 84' },
    ],
    attributes: [
      { key: 'size_br', label: 'Tamanho BR', value: '39' },
      { key: 'size_us', label: 'Tamanho US', value: '7.5' },
    ],
    accepts_offer: false, status: 'active', favorites_count: 55,
    seller: SELLER_B,
  },
  {
    id: 4827,
    slug: 'dior-saddle-bag-oblique',
    title: 'Saddle Bag Oblique Canvas Médio',
    description: 'Bolsa Saddle Dior em canvas Oblique com couro natural. Hardware dourado. Alça de ombro curta incluída. Comprada em 2020 na Dior Paris. Uso eventual, conservada.',
    brand:    { id: 7, name: 'Dior', slug: 'dior' },
    category: { id: 1, name: 'Bolsas', slug: 'bolsas' },
    condition: 'good', size: null, color: 'Oblique/Natural', material: 'Canvas/Couro',
    price: 520000, original_price: 980000,
    authenticity_status: 'verified', authenticity_tier: 'expert',
    cover_image: 'https://images.unsplash.com/photo-1566150905458-1bf1fc113f0d?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1566150905458-1bf1fc113f0d?w=600&h=800&fit=crop', alt: 'Dior Saddle Bag' },
    ],
    attributes: [
      { key: 'year',  label: 'Coleção',   value: '2020' },
      { key: 'size',  label: 'Tamanho',   value: 'Médio' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 76,
    seller: SELLER_A,
  },
  {
    id: 4828,
    slug: 'acne-studios-scarf-wool-check',
    title: 'Cachecol Wool Check — Big Scarf',
    description: 'Cachecol Acne Studios em lã check multicolorido. 100% lã, 200cm × 70cm. Comprado na Acne Studios SP. Lavagem a seco. Perfeito para o inverno, pouco uso.',
    brand:    { id: 8, name: 'Acne Studios', slug: 'acne-studios' },
    category: { id: 3, name: 'Acessórios', slug: 'acessorios' },
    condition: 'like_new', size: null, color: 'Multicolorido', material: 'Lã',
    price: 48000, original_price: 149000,
    authenticity_status: 'na',
    cover_image: 'https://images.unsplash.com/photo-1520903920243-00d872a2d1c9?w=600&h=800&fit=crop',
    images: [
      { url: 'https://images.unsplash.com/photo-1520903920243-00d872a2d1c9?w=600&h=800&fit=crop', alt: 'Cachecol Acne Studios' },
    ],
    attributes: [
      { key: 'material', label: 'Material', value: '100% lã merino' },
      { key: 'measures', label: 'Medidas',  value: '200cm × 70cm' },
    ],
    accepts_offer: true, status: 'active', favorites_count: 29,
    seller: SELLER_C,
  },
]

export const MOCK_AUTHENTICATED = MOCK_PRODUCTS.filter(p => p.authenticity_status === 'verified').slice(0, 4)
export const MOCK_NEWEST = MOCK_PRODUCTS

// ── Lojas ──────────────────────────────────────
export const MOCK_STORES = [
  {
    id: 1,
    slug: 'atelier-sp',
    store_name: 'Atelier São Paulo',
    is_verified: true,
    rating_avg: 4.9,
    sales_count: 312,
    followers_count: 1840,
    city: 'São Paulo',
    state: 'SP',
    banner: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1440&h=320&fit=crop',
    bio: 'Curadoria de peças de luxo e streetwear autenticadas. Especialistas em maisons francesas e marcas de alto padrão. Cada peça passa pela nossa triagem rigorosa de autenticidade antes de entrar no acervo.',
    policies: 'Envio em até 2 dias úteis via transportadora com rastreamento. Aceito devolução em até 3 dias caso a peça não corresponda ao anúncio.',
    products: MOCK_PRODUCTS.filter(p => p.seller?.slug === 'atelier-sp'),
  },
  {
    id: 2,
    slug: 'vintage-carioca',
    store_name: 'Vintage Carioca',
    is_verified: true,
    rating_avg: 4.7,
    sales_count: 148,
    followers_count: 620,
    city: 'Rio de Janeiro',
    state: 'RJ',
    banner: 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=1440&h=320&fit=crop',
    bio: 'Peças vintage e de luxo com a energia do Rio. Foco em calçados e streetwear das melhores marcas.',
    policies: 'Envio em até 3 dias úteis. Devolução em 3 dias após recebimento.',
    products: MOCK_PRODUCTS.filter(p => p.seller?.slug === 'vintage-carioca'),
  },
]

// ── Pedidos (comprador) ─────────────────────────
export const MOCK_ORDERS = [
  {
    code: 'MRC-2026-001',
    created_at: '2026-05-20T12:00:00Z',
    total: 42000,
    sub_orders: [{
      id: 11,
      status: 'shipped',
      tracking_code: 'BR123456789BR',
      seller: SELLER_A,
      items: [{
        id: 1,
        title_snapshot: 'Bolsa GG Marmont 22cm Matelassê',
        price_snapshot: 42000,
        product: { cover_image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=200&h=260&fit=crop' },
      }],
    }],
  },
  {
    code: 'MRC-2026-002',
    created_at: '2026-04-10T12:00:00Z',
    total: 89000,
    sub_orders: [{
      id: 12,
      status: 'completed',
      tracking_code: 'BR987654321BR',
      seller: SELLER_B,
      items: [
        {
          id: 2,
          title_snapshot: 'Nike Air Max 90 Essential',
          price_snapshot: 58000,
          product: { cover_image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=200&h=260&fit=crop' },
        },
        {
          id: 3,
          title_snapshot: 'Adidas Stan Smith',
          price_snapshot: 31000,
          product: { cover_image: 'https://images.unsplash.com/photo-1491553895911-0055eca6402d?w=200&h=260&fit=crop' },
        },
      ],
    }],
  },
]

// ── Endereços ────────────────────────────────────
export const MOCK_ADDRESSES = [
  {
    id: 1,
    label: 'Casa',
    recipient: 'Ana Teste',
    zip: '01310-100',
    street: 'Av. Paulista',
    number: '1000',
    complement: 'Apto 42',
    neighborhood: 'Bela Vista',
    city: 'São Paulo',
    state: 'SP',
    is_default: true,
  },
  {
    id: 2,
    label: 'Trabalho',
    recipient: 'Ana Teste',
    zip: '01310-200',
    street: 'Rua Augusta',
    number: '500',
    complement: 'Sala 301',
    neighborhood: 'Consolação',
    city: 'São Paulo',
    state: 'SP',
    is_default: false,
  },
]

// ── Buscas salvas ────────────────────────────────
export const MOCK_SAVED_SEARCHES = [
  { id: 1, label: 'Gucci bolsa preta', query: { q: 'gucci bolsa', brand: 'gucci', category: 'bolsas' }, created_at: '2026-05-10T12:00:00Z' },
  { id: 2, label: 'Nike Dunk Low 38',  query: { q: 'nike dunk low', size: '38' }, created_at: '2026-04-28T12:00:00Z' },
  { id: 3, label: 'Autenticados Prada', query: { brand: 'prada', authenticated: 'true' }, created_at: '2026-04-01T12:00:00Z' },
]

// ── Notificações ─────────────────────────────────
export const MOCK_NOTIFICATIONS = [
  { id: 1, type: 'order_shipped',  title: 'Pedido enviado',        body: 'Seu pedido MRC-2026-001 foi enviado com rastreio BR123456789BR.', read_at: null,                   created_at: '2026-06-04T10:00:00Z', url: '/conta/pedidos/MRC-2026-001' },
  { id: 2, type: 'new_message',    title: 'Nova mensagem',         body: 'Bruno Vendedor enviou uma mensagem sobre a Bolsa Marmont.',      read_at: null,                   created_at: '2026-06-03T15:30:00Z', url: '/mensagens?conversation=1'    },
  { id: 3, type: 'offer_received', title: 'Proposta recebida',     body: 'Você recebeu uma proposta de R$ 380 na Bolsa GG Marmont.',       read_at: '2026-06-02T09:00:00Z', created_at: '2026-06-02T08:45:00Z', url: '/mensagens?conversation=2'    },
  { id: 4, type: 'order_complete', title: 'Compra concluída',      body: 'Sua compra MRC-2026-002 foi concluída. Deixe sua avaliação!',    read_at: '2026-05-01T12:00:00Z', created_at: '2026-05-01T11:00:00Z', url: '/conta/pedidos/MRC-2026-002'  },
]

// ── Conversas (chat) ─────────────────────────────
export const MOCK_CONVERSATIONS = [
  {
    id: 1,
    with_user: { id: 102, name: 'Bruno Vendedor', avatar: null, slug: 'atelier-sp' },
    product: { id: 4821, slug: 'gucci-bolsa-marmont-22cm', title: 'Bolsa GG Marmont 22cm', cover_image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=60&h=80&fit=crop' },
    last_message: { body: 'Oi, ainda está disponível?', created_at: '2026-06-04T10:00:00Z', sender_id: 101 },
    unread_count: 1,
    messages: [
      { id: 1, body: 'Olá! Tenho interesse na bolsa, ainda está disponível?', sender_id: 101, sender: { name: 'Ana Teste' }, is_support: false, created_at: '2026-06-03T09:00:00Z', attachment_url: null },
      { id: 2, body: 'Oi! Sim, está disponível. Condição impecável, acompanha dustbag e caixa originais.', sender_id: 102, sender: { name: 'Bruno Vendedor' }, is_support: false, created_at: '2026-06-03T09:15:00Z', attachment_url: null },
      { id: 3, body: 'Oi, ainda está disponível?', sender_id: 101, sender: { name: 'Ana Teste' }, is_support: false, created_at: '2026-06-04T10:00:00Z', attachment_url: null },
    ],
  },
  {
    id: 2,
    with_user: { id: 103, name: 'Vintage Carioca', avatar: null, slug: 'vintage-carioca' },
    product: { id: 4823, slug: 'nike-air-jordan-1-retro-chicago', title: 'Nike Air Max 90 Essential', cover_image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=60&h=80&fit=crop' },
    last_message: { body: 'Posso fazer por R$ 520 incluindo o frete.', created_at: '2026-06-01T14:00:00Z', sender_id: 103 },
    unread_count: 0,
    messages: [
      { id: 4, body: 'Aceita proposta de R$ 500?', sender_id: 101, sender: { name: 'Ana Teste' }, is_support: false, created_at: '2026-05-31T11:00:00Z', attachment_url: null },
      { id: 5, body: 'Posso fazer por R$ 520 incluindo o frete.', sender_id: 103, sender: { name: 'Vintage Carioca' }, is_support: false, created_at: '2026-06-01T14:00:00Z', attachment_url: null },
    ],
  },
]

// ── Métricas do vendedor ─────────────────────────
export const MOCK_SELLER_METRICS = {
  gmv_month:       380000,
  orders_month:    9,
  views_month:     1240,
  conversion_rate: 0.021,
  active_listings: 7,
  pending_orders:  2,
}

// ── Pedidos do vendedor ──────────────────────────
export const MOCK_SELLER_ORDERS = [
  {
    id: 11,
    code: 'MRC-2026-001',
    status: 'shipped',
    created_at: '2026-05-20T12:00:00Z',
    tracking_code: 'BR123456789BR',
    buyer: { name: 'Ana Teste' },
    shipping_address: { city: 'São Paulo', state: 'SP' },
    items: [{
      id: 1,
      title_snapshot: 'Bolsa GG Marmont 22cm',
      price_snapshot: 42000,
      product: { cover_image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=200&h=260&fit=crop' },
    }],
    total: 42000,
  },
  {
    id: 15,
    code: 'MRC-2026-005',
    status: 'preparing',
    created_at: '2026-06-03T12:00:00Z',
    tracking_code: null,
    buyer: { name: 'Carlos Santos' },
    shipping_address: { city: 'Rio de Janeiro', state: 'RJ' },
    items: [{
      id: 5,
      title_snapshot: 'Zara Blazer Oversized',
      price_snapshot: 24000,
      product: { cover_image: 'https://images.unsplash.com/photo-1594938298603-c8148c4b4283?w=200&h=260&fit=crop' },
    }],
    total: 24000,
  },
]

// ── Financeiro do vendedor ───────────────────────
export const MOCK_SELLER_BALANCE = {
  available_cents:       28500,
  pending_cents:         13500,
  next_withdrawal_date:  '2026-06-09',
  withdrawal_min_cents:  2000,
  withdrawal_frequency:  '2× por semana',
}

export const MOCK_SELLER_LEDGER = [
  { id: 1, type: 'sale',       description: 'Venda MRC-2026-001 — Bolsa GG Marmont',  amount_cents:  34440, balance_after_cents:  34440, created_at: '2026-05-21T10:00:00Z' },
  { id: 2, type: 'commission', description: 'Comissão 13% — MRC-2026-001',            amount_cents: -5460,  balance_after_cents:  28980, created_at: '2026-05-21T10:01:00Z' },
  { id: 3, type: 'sale',       description: 'Venda MRC-2026-004 — Dior Selle Bag',    amount_cents:  56550, balance_after_cents:  85530, created_at: '2026-05-10T14:00:00Z' },
  { id: 4, type: 'commission', description: 'Comissão 13% — MRC-2026-004',            amount_cents: -8970,  balance_after_cents:  76560, created_at: '2026-05-10T14:01:00Z' },
  { id: 5, type: 'withdrawal', description: 'Saque — Bradesco ****1234',              amount_cents: -50000, balance_after_cents:  26560, created_at: '2026-05-07T09:00:00Z' },
]

export const MOCK_SELLER_WITHDRAWALS = [
  { id: 1, amount_cents: 50000, status: 'paid',      requested_at: '2026-05-07T09:00:00Z', paid_at: '2026-05-08T11:00:00Z', bank_info: 'Bradesco ****1234' },
  { id: 2, amount_cents: 28000, status: 'processing', requested_at: '2026-06-04T09:00:00Z', paid_at: null,                  bank_info: 'Nubank ****5678'  },
]

// ── Avaliações do vendedor ───────────────────────
export const MOCK_SELLER_REVIEWS = [
  { id: 1, rating: 5, comment: 'Peça chegou em perfeitas condições, exatamente como descrito. Vendedor super atencioso!', buyer: { name: 'Ana T.' }, product: { title: 'Bolsa GG Marmont 22cm' }, created_at: '2026-05-22T10:00:00Z', reply: null },
  { id: 2, rating: 5, comment: 'Ótimo vendedor, embalagem cuidadosa e entrega rápida. Recomendo!', buyer: { name: 'Mariana S.' }, product: { title: 'Dior Saddle Bag' }, created_at: '2026-05-12T14:00:00Z', reply: 'Obrigado! Fico feliz que tenha gostado. Sempre à disposição 🙂' },
  { id: 3, rating: 4, comment: 'Bolsa linda e autêntica. Demorou um dia a mais para enviar, mas chegou em perfeito estado.', buyer: { name: 'Fernanda R.' }, product: { title: 'Gucci Marmont Small' }, created_at: '2026-04-30T16:00:00Z', reply: null },
]

// ── Assinatura e faturas do vendedor ────────────
export const MOCK_SELLER_SUBSCRIPTION = {
  plan_slug:      'pro',
  plan_name:      'Pró',
  status:         'active',
  renews_at:      '2026-07-05T00:00:00Z',
  price_cents:    4990,
  listings_used:  7,
  listings_limit: 50,
  boosts_used:    3,
  boosts_limit:   5,
}

export const MOCK_SELLER_INVOICES = [
  { id: 1, period: 'Junho 2026',  amount_cents: 4990, status: 'paid', paid_at: '2026-06-05T09:00:00Z' },
  { id: 2, period: 'Maio 2026',   amount_cents: 4990, status: 'paid', paid_at: '2026-05-05T09:00:00Z' },
  { id: 3, period: 'Abril 2026',  amount_cents: 4990, status: 'paid', paid_at: '2026-04-05T09:00:00Z' },
]

// ── Usuários de teste ───────────────────────────
export const MOCK_USERS = [
  {
    id: 101,
    name: 'Ana Teste',
    email: 'comprador@teste.com',
    type: 'buyer',
    avatar: null,
    phone: '(11) 91111-0001',
  },
  {
    id: 102,
    name: 'Bruno Vendedor',
    email: 'vendedor@teste.com',
    type: 'both',
    avatar: null,
    phone: '(11) 92222-0002',
    seller: {
      id: 1,
      slug: 'atelier-sp',
      store_name: 'Atelier São Paulo',
      plan_slug: 'pro',
    },
  },
]

// ── Planos ──────────────────────────────────────
export const MOCK_PLANS = [
  {
    slug: 'vitrine',
    name: 'Vitrine',
    price_month_cents: null,
    commission_rate: 0.18,
    max_active_listings: 10,
    included_boosts_per_cycle: 1,
    withdrawal_min_cents: 5000,
    withdrawal_frequency: 'Semanal',
    features: { coupons: false, analytics: false, priority_support: false },
  },
  {
    slug: 'pro',
    name: 'Pró',
    price_month_cents: 4990,
    commission_rate: 0.13,
    max_active_listings: 50,
    included_boosts_per_cycle: 5,
    withdrawal_min_cents: 2000,
    withdrawal_frequency: '2× por semana',
    features: { coupons: true, analytics: false, priority_support: false },
  },
  {
    slug: 'atelier',
    name: 'Atelier',
    price_month_cents: 14990,
    commission_rate: 0.09,
    max_active_listings: null,
    included_boosts_per_cycle: 20,
    withdrawal_min_cents: 1000,
    withdrawal_frequency: 'Sob demanda',
    features: { coupons: true, analytics: true, priority_support: true },
  },
]
