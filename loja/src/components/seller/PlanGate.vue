<script setup>
import { computed } from 'vue'
import { usePlanStore } from '@/stores/plan'
import PlanUpgradePrompt from './PlanUpgradePrompt.vue'

const props = defineProps({
  feature: { type: String, required: true },
  upgradeTo: { type: String, default: 'pro' },
  savingsPerMonth: Number,
})

const plan = usePlanStore()
const allowed = computed(() => plan.can(props.feature))
</script>

<template>
  <slot v-if="allowed" />
  <PlanUpgradePrompt
    v-else
    :feature="props.feature"
    :upgrade-to="props.upgradeTo"
    :savings-per-month="props.savingsPerMonth"
  />
</template>
