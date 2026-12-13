<template>
  <section class="max-w-6xl mx-auto py-12 px-4 text-white relative" data-service-pricing>
    <div class="mb-6"><h2 class="text-3xl font-bold mb-3">{{ sectionTitle || t('pricing_global.title') }}</h2><p class="text-slate-400">{{ t('serviceCatalog.note') }}</p></div>
    <p v-if="error" role="alert">{{ t('serviceCatalog.unavailable') }} <button class="underline" @click="load">{{ t('webPackages.retry') }}</button></p>
    <p v-else-if="!catalog" role="status">{{ t('serviceCatalog.loading') }}</p>
    <ul v-else class="space-y-4">
      <li v-for="item in visibleServices" :key="item.code" :data-service-code="item.code" class="border border-slate-700 rounded p-4 bg-slate-800 shadow hover:border-purple-500 transition">
        <button @click="opened[item.code] = !opened[item.code]" :aria-expanded="!!opened[item.code]" class="w-full text-left flex flex-col gap-3 sm:flex-row sm:justify-between sm:items-center">
          <span><span class="font-semibold">{{ serviceName(item, locale) }}</span> <span class="text-xs text-purple-400">[{{ t('pricing_global.more') }}]</span></span>
          <span class="text-sm text-slate-300"><ServicePrice :code="item.code" /></span>
        </button>
        <div v-if="opened[item.code]" class="mt-3 text-sm text-slate-300 border-t border-slate-600 pt-3">
          <p class="mb-2">{{ t('pricing_global.services.' + item.id + '.description', { hosting: serviceMoney(catalog.domain_hosting_estimate_minor, locale) }) }}</p>
          <p v-if="item.mode === 'quote' && item.amount_minor" class="mb-3">{{ t('serviceCatalog.projectTerms') }}</p>
          <p v-else-if="item.mode === 'base'" class="mb-3">{{ t('serviceCatalog.baseScope') }}</p>
          <div class="flex flex-wrap gap-3">
            <button @click="inquire(item)" class="px-3 py-2 bg-purple-600 hover:bg-purple-700 rounded">{{ t('pricing_global.request') }}</button>
            <button v-if="item.mode === 'base'" @click="addToCart({ service_code: item.code, quantity: 1 })" class="px-3 py-2 bg-purple-600 hover:bg-purple-700 rounded">{{ t('pricingPage.addCart') }}</button>
          </div>
        </div>
      </li>
    </ul>
    <RequestOfferModal :visible="!!selected" :selected-service="selected ? serviceName(selected, locale) : ''" :service-code="selected?.code" @close="selected = null" />
  </section>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { serviceCatalog as catalog, serviceCatalogError as error, loadServiceCatalog, serviceName, serviceMoney } from '@/utils/ServiceCatalog'
import { addToCart } from '@/utils/CartService'
import ServicePrice from './ServicePrice.vue'
import RequestOfferModal from './RequestOfferModal.vue'
const props = defineProps({ serviceIds: { type: Array, default: () => [] }, sectionTitle: { type: String, default: '' } })
const { t, locale } = useI18n()
const opened = ref({}), selected = ref(null)
const visibleServices = computed(() => catalog.value?.services.filter(s => !props.serviceIds.length || props.serviceIds.includes(s.id)) || [])
function inquire(item) { selected.value = item }
function load() { loadServiceCatalog(true).catch(() => {}) }
onMounted(() => loadServiceCatalog().catch(() => {}))
</script>
