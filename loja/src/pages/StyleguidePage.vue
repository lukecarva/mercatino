<script setup>
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppChip from '@/components/ui/AppChip.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AuthenticitySeal from '@/components/product/AuthenticitySeal.vue'
import ConditionTag from '@/components/product/ConditionTag.vue'
import PriceTag from '@/components/product/PriceTag.vue'
import PlanBadge from '@/components/seller/PlanBadge.vue'
import PlanUpgradePrompt from '@/components/seller/PlanUpgradePrompt.vue'
import { ref } from 'vue'

const sampleInput = ref('')

const sampleProduct = {
  id: 4821,
  slug: 'gucci-marmont-22cm',
  title: 'Bolsa Marmont 22cm',
  brand: { name: 'GUCCI' },
  condition: 'like_new',
  size: null,
  price: 420000,
  original_price: 580000,
  authenticity_status: 'verified',
  authenticity_tier: 'authenticated',
  seller: { is_verified: true },
  cover_image: null,
}
</script>

<template>
  <div class="min-h-screen px-8 py-12 max-w-[1440px] mx-auto" style="background-color: var(--color-paper)">
    <h1 class="font-display text-5xl mb-2" style="color: var(--color-ink)">Mercatino — Styleguide</h1>
    <p class="text-sm mb-12" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
      Sistema de design v0.1 · Sprint 0
    </p>

    <!-- Cores -->
    <section class="mb-16">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Paleta de cores</h2>
      <div class="flex flex-wrap gap-3">
        <div v-for="[name, hex, bg] in [
          ['--paper', '#F3F0E9', 'var(--color-paper)'],
          ['--surface', '#FBFAF6', 'var(--color-surface)'],
          ['--ink', '#16130F', 'var(--color-ink)'],
          ['--ink-muted', '#6E675C', 'var(--color-ink-muted)'],
          ['--hairline', '#DEDACE', 'var(--color-hairline)'],
          ['--accent', '#E2402A', 'var(--color-accent)'],
          ['--verified', '#274134', 'var(--color-verified)'],
          ['--verified-foil', '#B4924E', 'var(--color-verified-foil)'],
        ]" :key="name" class="flex flex-col gap-1">
          <div class="w-20 h-20 border" :style="`background: ${bg}; border-color: var(--color-hairline)`" />
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">{{ name }}</p>
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">{{ hex }}</p>
        </div>
      </div>
    </section>

    <!-- Tipografia -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Tipografia</h2>
      <div class="flex flex-col gap-4">
        <p style="font-family: var(--font-display); font-size: 72px; line-height: 1; color: var(--color-ink)">Display XL — Fraunces</p>
        <p style="font-family: var(--font-display); font-size: 48px; line-height: 1; color: var(--color-ink)">Display L — Título de seção</p>
        <p style="font-family: var(--font-display); font-size: 28px; color: var(--color-ink)">Título — Nome da peça na PDP</p>
        <p style="font-family: var(--font-display); font-size: 32px; color: var(--color-accent)">R$ 4.200 — Preço em acento</p>
        <p style="font-family: var(--font-ui); font-size: 16px; line-height: 1.55; color: var(--color-ink)">Corpo — Hanken Grotesk 16px, line-height 1.55. Interface legível e neutra onde precisa ser funcional.</p>
        <p style="font-family: var(--font-ui); font-size: 13px; letter-spacing: 0.02em; text-transform: uppercase; color: var(--color-ink-muted)">UI LABEL — 13PX HANKEN GROTESK TRACKING +2%</p>
        <p style="font-family: var(--font-mono); font-size: 12px; letter-spacing: 0.01em; color: var(--color-ink-muted)">COND. A · SEMINOVO · #AR-04821 · JetBrains Mono 12px</p>
      </div>
    </section>

    <!-- Botões -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Botões</h2>
      <div class="flex flex-wrap gap-4 items-center">
        <AppButton variant="primary">Comprar agora</AppButton>
        <AppButton variant="primary" size="lg">Comprar agora (lg)</AppButton>
        <AppButton variant="secondary">Adicionar à sacola</AppButton>
        <AppButton variant="ghost">Fazer proposta</AppButton>
        <AppButton variant="primary" :loading="true">Carregando</AppButton>
        <AppButton variant="primary" :disabled="true">Desabilitado</AppButton>
      </div>
    </section>

    <!-- Input -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Inputs</h2>
      <div class="grid grid-cols-3 gap-6">
        <AppInput v-model="sampleInput" label="Campo padrão" placeholder="Texto aqui..." />
        <AppInput v-model="sampleInput" label="Com erro" placeholder="Texto..." error="Campo obrigatório" />
        <AppInput v-model="sampleInput" label="Desabilitado" placeholder="Não editável" :disabled="true" />
      </div>
    </section>

    <!-- Badges e chips -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Badges e Chips</h2>
      <div class="flex flex-wrap gap-3 items-center mb-6">
        <AppBadge variant="default">Padrão</AppBadge>
        <AppBadge variant="accent">Promoção</AppBadge>
        <AppBadge variant="verified">Autenticado</AppBadge>
        <AppBadge variant="foil">Expert</AppBadge>
        <AppBadge variant="muted">Rascunho</AppBadge>
      </div>
      <div class="flex flex-wrap gap-2">
        <AppChip label="Gucci" removable />
        <AppChip label="Bolsas" removable />
        <AppChip label="Condição: A" removable />
        <AppChip label="Autenticado" removable />
      </div>
    </section>

    <!-- Skeletons -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Skeletons</h2>
      <div class="flex flex-col gap-3 max-w-xs">
        <AppSkeleton height="200px" />
        <AppSkeleton height="12px" width="60%" />
        <AppSkeleton height="10px" width="80%" />
        <AppSkeleton height="16px" width="40%" />
      </div>
    </section>

    <!-- Selos de autenticidade -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Selos de autenticidade</h2>
      <div class="flex gap-8 items-end">
        <div class="flex flex-col items-center gap-2">
          <AuthenticitySeal tier="authenticated" size="sm" />
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">authenticated · sm</p>
        </div>
        <div class="flex flex-col items-center gap-2">
          <AuthenticitySeal tier="authenticated" size="md" />
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">authenticated · md</p>
        </div>
        <div class="flex flex-col items-center gap-2">
          <AuthenticitySeal tier="expert" size="md" />
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">expert · md (foil)</p>
        </div>
        <div class="flex flex-col items-center gap-2">
          <AuthenticitySeal tier="authenticated" size="lg" />
          <p class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">authenticated · lg</p>
        </div>
      </div>
    </section>

    <!-- Tags de condição -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Tags de condição</h2>
      <div class="flex flex-wrap gap-3">
        <ConditionTag condition="new_tag" />
        <ConditionTag condition="like_new" size="M" />
        <ConditionTag condition="very_good" size="38" />
        <ConditionTag condition="good" />
        <ConditionTag condition="fair" />
      </div>
    </section>

    <!-- Preços -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">PriceTag</h2>
      <div class="flex gap-12">
        <PriceTag :price="420000" :original-price="580000" size="sm" />
        <PriceTag :price="420000" :original-price="580000" size="md" />
        <PriceTag :price="420000" size="lg" />
      </div>
    </section>

    <!-- Planos -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Planos</h2>
      <div class="flex gap-3 mb-6">
        <PlanBadge slug="vitrine" />
        <PlanBadge slug="pro" />
        <PlanBadge slug="atelier" />
      </div>
      <div class="max-w-lg">
        <PlanUpgradePrompt feature="Criação de cupons próprios" upgrade-to="pro" :savings-per-month="5000" />
      </div>
    </section>

    <!-- Card de produto (mock sem imagem) -->
    <section class="mb-16 hairline-t pt-12">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">ProductCard (mock)</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 max-w-2xl">
        <div v-for="i in 4" :key="i">
          <!-- Card manual para preview sem API -->
          <div class="group cursor-pointer">
            <div class="relative" style="aspect-ratio: 3/4; background-color: var(--color-hairline); border-radius: var(--radius)">
              <div class="w-full h-full flex items-center justify-center">
                <span class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">FOTO</span>
              </div>
              <div class="absolute bottom-2 left-2">
                <AuthenticitySeal size="sm" />
              </div>
            </div>
            <div class="mt-2 hairline-t pt-2">
              <p class="text-xs font-semibold tracking-wider uppercase" style="color: var(--color-ink-muted); font-family: var(--font-ui)">GUCCI</p>
              <p class="text-sm mt-0.5" style="font-family: var(--font-ui)">Bolsa Marmont 22cm</p>
              <ConditionTag condition="like_new" class="mt-1.5" />
              <p class="mt-1.5 font-display text-xl" style="color: var(--color-accent)">R$ 4.200</p>
              <p class="text-xs mt-0.5" style="color: var(--color-verified); font-family: var(--font-ui)">✓ vendedor verificado</p>
              <p class="text-xs mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-mono)">#AR-0482{{ i }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
