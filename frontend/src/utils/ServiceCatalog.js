import { ref } from 'vue'
import api from '@/api/http'

export const serviceCatalog = ref(null)
export const serviceCatalogError = ref(false)
let pending
export async function loadServiceCatalog(force = false) {
  if (pending) return pending
  if (serviceCatalog.value && !force) return serviceCatalog.value
  serviceCatalogError.value = false
  pending = api.get('/service-catalog').then(({ data }) => {
    serviceCatalog.value = data
    return data
  }).catch(error => { serviceCatalogError.value = true; throw error }).finally(() => { pending = null })
  return pending
}
export const serviceName = (service, locale) => service?.names?.[locale] || service?.names?.sr || service?.code
export function serviceMoney(amount, locale = 'sr', digits = 0) {
  if (!Number.isSafeInteger(amount)) return '—'
  return new Intl.NumberFormat({ sr: 'sr-RS', en: 'en-GB', de: 'de-DE' }[locale] || 'sr-RS', {
    style: 'currency', currency: 'RSD', minimumFractionDigits: digits, maximumFractionDigits: digits,
  }).format(amount / 100)
}

export const servicePricingMixin = {
  created() { loadServiceCatalog().catch(() => {}) },
  computed: {
    servicePriceParams() {
      const services = serviceCatalog.value?.services || []
      const amount = id => services.find(s => s.code === `svc-${id}`)?.amount_minor
      const price = id => Number.isSafeInteger(amount(id)) ? serviceMoney(amount(id), this.$i18n.locale) : this.$t('serviceCatalog.unavailable')
      return { logoPrice: price(18), starterPrice: price(1), basicPrice: price(2), proPrice: price(3), premiumPrice: price(4), businessPrice: price(5),
        proRange: price(1) + ' – ' + price(5), hosting: serviceMoney(serviceCatalog.value?.domain_hosting_estimate_minor, this.$i18n.locale) }
    },
  },
  methods: { serviceText(key, args = {}) { return this.$t(key, { ...this.servicePriceParams, ...args }) } },
}
