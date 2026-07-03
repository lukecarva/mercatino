import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  // ── Públicas ──────────────────────────────────────
  {
    path: '/',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/pages/HomePage.vue') },
      { path: 'buscar', name: 'search', component: () => import('@/pages/SearchPage.vue') },
      { path: 'categoria/:slug', name: 'category', component: () => import('@/pages/SearchPage.vue') },
      { path: 'marca/:slug', name: 'brand', component: () => import('@/pages/SearchPage.vue') },
      { path: 'peca/:slug', name: 'product', component: () => import('@/pages/ProductPage.vue') },
      { path: 'loja/:slug', name: 'store', component: () => import('@/pages/StorePage.vue') },
      { path: 'planos', name: 'plans', component: () => import('@/pages/PlansPage.vue') },
      { path: 'como-autenticamos', name: 'authentication', component: () => import('@/pages/StaticPage.vue'), props: { page: 'authentication' } },
      { path: 'protecao-ao-comprador', name: 'buyer-protection', component: () => import('@/pages/StaticPage.vue'), props: { page: 'buyer-protection' } },
    ],
  },

  // ── Autenticação (só para visitantes) ─────────────
  {
    path: '/',
    component: () => import('@/layouts/AuthLayout.vue'),
    meta: { requireGuest: true },
    children: [
      { path: 'entrar', name: 'login', component: () => import('@/pages/auth/LoginPage.vue') },
      { path: 'cadastrar', name: 'register', component: () => import('@/pages/auth/RegisterPage.vue') },
      { path: 'recuperar-senha', name: 'forgot-password', component: () => import('@/pages/auth/ForgotPasswordPage.vue') },
      { path: 'redefinir-senha', name: 'reset-password', component: () => import('@/pages/auth/ResetPasswordPage.vue') },
    ],
  },

  // ── Checkout ──────────────────────────────────────
  {
    path: '/sacola',
    name: 'cart',
    component: () => import('@/pages/CartPage.vue'),
  },
  {
    path: '/checkout',
    component: () => import('@/layouts/CheckoutLayout.vue'),
    meta: { requireAuth: true },
    children: [
      { path: '', name: 'checkout', component: () => import('@/pages/CheckoutPage.vue') },
      { path: 'confirmacao/:code', name: 'order-confirmation', component: () => import('@/pages/OrderConfirmationPage.vue') },
    ],
  },

  // ── Conta do comprador ────────────────────────────
  {
    path: '/conta',
    component: () => import('@/layouts/AccountLayout.vue'),
    meta: { requireAuth: true },
    children: [
      { path: '', redirect: { name: 'account-orders' } },
      { path: 'perfil', name: 'account-profile', component: () => import('@/pages/account/ProfilePage.vue') },
      { path: 'enderecos', name: 'account-addresses', component: () => import('@/pages/account/AddressesPage.vue') },
      { path: 'pedidos', name: 'account-orders', component: () => import('@/pages/account/OrdersPage.vue') },
      { path: 'pedidos/:code', name: 'account-order-detail', component: () => import('@/pages/account/OrderDetailPage.vue') },
      { path: 'favoritos', name: 'account-favorites', component: () => import('@/pages/account/FavoritesPage.vue') },
      { path: 'buscas-salvas', name: 'account-saved-searches', component: () => import('@/pages/account/SavedSearchesPage.vue') },
      { path: 'cupons', name: 'account-coupons', component: () => import('@/pages/account/CouponsPage.vue') },
      { path: 'notificacoes', name: 'account-notifications', component: () => import('@/pages/account/NotificationsPage.vue') },
      { path: 'disputas/:id', name: 'account-dispute', component: () => import('@/pages/account/DisputePage.vue') },
      { path: 'quero-vender', name: 'become-seller', component: () => import('@/pages/account/BecomeSellerPage.vue') },
    ],
  },

  // ── Painel do vendedor ────────────────────────────
  {
    path: '/vender',
    component: () => import('@/layouts/SellerLayout.vue'),
    meta: { requireAuth: true, requireSeller: true },
    children: [
      { path: '', redirect: { name: 'seller-dashboard' } },
      { path: 'dashboard', name: 'seller-dashboard', component: () => import('@/pages/seller/DashboardPage.vue') },
      { path: 'anuncios', name: 'seller-listings', component: () => import('@/pages/seller/ListingsPage.vue') },
      { path: 'anuncios/novo', name: 'seller-listing-new', component: () => import('@/pages/seller/ListingWizardPage.vue') },
      { path: 'anuncios/:id/editar', name: 'seller-listing-edit', component: () => import('@/pages/seller/ListingWizardPage.vue') },
      { path: 'pedidos', name: 'seller-orders', component: () => import('@/pages/seller/OrdersPage.vue') },
      { path: 'financeiro', name: 'seller-finances', component: () => import('@/pages/seller/FinancesPage.vue') },
      { path: 'avaliacoes', name: 'seller-reviews', component: () => import('@/pages/seller/ReviewsPage.vue') },
      { path: 'plano',  name: 'seller-plan',    component: () => import('@/pages/seller/PlanPage.vue') },
      { path: 'perfil', name: 'seller-profile', component: () => import('@/pages/seller/SellerProfilePage.vue') },
    ],
  },

  // ── Mensagens ─────────────────────────────────────
  {
    path: '/mensagens',
    name: 'messages',
    component: () => import('@/pages/MessagesPage.vue'),
    meta: { requireAuth: true },
  },

  // ── Styleguide (dev) ──────────────────────────────
  {
    path: '/styleguide',
    name: 'styleguide',
    component: () => import('@/pages/StyleguidePage.vue'),
  },

  // ── 404 ───────────────────────────────────────────
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/pages/NotFoundPage.vue') },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    // Preserva posição ao voltar da PDP para resultados
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0, behavior: 'smooth' }
  },
})

let hydrated = false

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Hidrata o usuário uma única vez na carga do app (modo cookie: tenta GET /me;
  // se não houver sessão válida, o usuário segue como visitante sem redirect).
  if (!hydrated && !auth.user) {
    hydrated = true
    await auth.fetchUser()
  }

  if (to.meta.requireAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requireGuest && auth.isAuthenticated) {
    return { name: 'home' }
  }

  if (to.meta.requireSeller && !auth.isSeller) {
    return { name: 'home' }
  }
})

export default router
