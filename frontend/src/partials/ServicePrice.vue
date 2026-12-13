<template>
  <span v-if="error">{{ t('serviceCatalog.unavailable') }}</span>
  <span v-else-if="!catalog">{{ t('serviceCatalog.loading') }}</span>
  <span v-else-if="isNegotiated">{{ t('serviceCatalog.negotiated') }}</span>
  <span v-else>{{ t('serviceCatalog.from') }} {{ price }} {{ t('serviceCatalog.periods.' + period) }}</span>
</template>
<script setup>
import { computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { serviceCatalog as catalog, serviceCatalogError as error, loadServiceCatalog, serviceMoney } from '@/utils/ServiceCatalog'
const props = defineProps({ code: String, codes: Array, negotiated: Boolean })
const { t, locale } = useI18n()
const selected = computed(() => catalog.value?.services.filter(s => (props.codes || [props.code]).includes(s.code)) || [])
const isNegotiated = computed(() => props.negotiated || selected.value[0]?.price_type === 'negotiated')
const period = computed(() => selected.value[0]?.period || 'quote')
const price = computed(() => {
  const values = selected.value.map(s => s.amount_minor).filter(Number.isSafeInteger)
  if (!values.length) return '—'
  const min = Math.min(...values), max = Math.max(...values)
  return serviceMoney(min, locale.value) + (max !== min ? ' – ' + serviceMoney(max, locale.value) : '')
})
onMounted(() => loadServiceCatalog().catch(() => {}))
</script>
