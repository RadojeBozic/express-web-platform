<template>
  <section id="softverski-paketi" class="max-w-6xl mx-auto px-4 py-10 text-white sm:px-6" aria-labelledby="software-title">
    <span id="software-packages" class="block" aria-hidden="true"></span>
    <div class="border-t border-slate-800 pt-8 mb-10">
      <p class="text-purple-300 text-sm mb-3">01 / {{ t('pricingPage.software') }}</p>
      <h2 id="software-title" class="text-3xl md:text-4xl font-bold mb-4">{{ t('software.title') }}</h2>
      <p class="text-slate-400 max-w-3xl">{{ t('software.payment') }}</p>
    </div>
    <p v-if="loadError" role="alert">{{ t('software.error') }} <button class="underline" @click="load">{{ t('software.retry') }}</button></p>
    <div v-for="product in ['agrobim', 'ekomplet', 'gbs']" :key="product" :data-product="product" class="mb-12 rounded-2xl border border-slate-800 bg-slate-900/50 p-4 md:p-7">
      <div class="mb-6 max-w-3xl">
        <h3 class="text-2xl font-semibold mb-3">{{ productName(product) }}</h3>
        <p class="text-slate-400 mb-3 text-sm leading-relaxed">{{ t('software.' + product + 'Note') }}</p>
        <a :href="sources[product]" target="_blank" rel="noopener noreferrer" class="text-purple-300 underline text-sm">{{ t(product === 'ekomplet' ? 'software.packagesTrial' : 'software.packagesLink') }} ↗</a>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4" :class="product === 'gbs' ? 'xl:grid-cols-4' : 'xl:grid-cols-3'">
        <article v-for="group in groups(product)" :key="group.key" :data-plan-code="chosen(group).code" class="min-w-0 flex flex-col rounded-xl border border-slate-700 bg-slate-900 p-5 hover:border-purple-400/60 transition">
          <div class="flex items-start justify-between gap-2">
            <h4 class="text-xl font-semibold">{{ chosen(group).name === 'custom' ? t('software.custom') : chosen(group).product === 'agrobim' && chosen(group).offer === 'free' ? t('software.free') : chosen(group).product === 'agrobim' ? t('software.agroNames.' + chosen(group).name) : chosen(group).name }}</h4>
            <span v-if="chosen(group).offer === 'beta'" class="rounded-full bg-purple-500/15 px-2 py-1 text-xs text-purple-200">Beta</span>
          </div>
          <p class="font-bold tracking-tight mt-5 mb-2" :class="product === 'gbs' ? 'text-2xl' : 'text-3xl'">{{ price(chosen(group)) }}</p>
          <p v-if="product === 'gbs' && chosen(group).name === 'Basic'" class="my-3 flex items-center text-sm text-slate-300 md:min-h-[4.5rem]">{{ t('software.gbsFreeForever') }}</p>
          <label v-else-if="group.plans.length > 1" class="block text-sm text-slate-300 my-3">{{ t('pricingPage.period') }}
            <select v-model="choices[group.key]" class="block mt-2 w-full rounded-lg border-slate-600 bg-slate-800 text-white">
              <option v-for="plan in group.plans" :key="plan.code" :value="plan.code">{{ t('software.period.' + plan.period) }}</option>
            </select>
          </label>
          <p v-else class="my-3 text-sm text-slate-300">{{ t('software.period.' + chosen(group).period) }}</p>
          <p class="text-sm text-slate-400">{{ t('software.unit.' + chosen(group).unit) }}</p>
          <p v-if="chosen(group).capacity" class="mt-3 text-sm">{{ t('software.capacity', { count: chosen(group).capacity }) }}</p>
          <p v-if="product === 'agrobim'" class="mt-3 text-sm text-slate-300">{{ agroTerms(chosen(group)) }}</p>
          <p v-if="chosen(group).offer === 'beta'" class="mt-3 text-purple-300 text-xs leading-relaxed">{{ t('software.betaNote') }}</p>
          <p class="mt-3 mb-5 text-xs text-slate-500">{{ t('software.tax') }}</p>
          <button v-if="chosen(group).billable" class="mt-auto bg-purple-600 hover:bg-purple-500 rounded-lg px-4 py-3 font-medium" @click="select(chosen(group))">{{ t('software.request') }}</button>
          <a v-else-if="product === 'gbs' && chosen(group).offer === 'free'" :href="gbsLinks.register" class="mt-auto text-center bg-purple-600 hover:bg-purple-500 rounded-lg px-4 py-3 font-medium">{{ t('software.gbsStart') }} ↗</a>
          <a v-else-if="chosen(group).offer === 'free'" href="https://agrobim.digital/proizvodnja" class="mt-auto text-center border border-slate-600 hover:bg-slate-800 rounded-lg px-4 py-3">{{ t('software.freeAction') }}</a>
          <button v-else class="mt-auto bg-slate-800 hover:bg-slate-700 rounded-lg px-4 py-3" @click="inquiry = chosen(group)">{{ t('software.inquiry') }}</button>
        </article>
      </div>
      <button v-if="product === 'gbs' && gbsInquiry" class="mt-5 text-purple-300 underline" @click="inquiry = gbsInquiry">{{ t('software.custom') }} · {{ t('software.inquiry') }}</button>
    </div>
    <RequestOfferModal :key="inquiry?.code" :visible="!!inquiry" :selectedService="inquiry ? `${productName(inquiry.product)} — ${inquiry.name === 'custom' ? t('software.custom') : inquiry.name}` : ''" @close="inquiry = null" />
    <div v-if="selected" class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4" @keydown.esc="close" @keydown.tab="trapFocus">
      <div role="dialog" aria-modal="true" aria-labelledby="software-dialog-title" class="relative bg-slate-900 rounded-lg p-6 w-full max-w-lg max-h-[90dvh] overflow-y-auto">
        <button class="absolute right-3 top-2 text-2xl" :aria-label="t('software.close')" @click="close">×</button>
        <h3 id="software-dialog-title" class="text-xl font-bold mb-4">{{ productName(selected.product) }} {{ selected.name }} {{ selected.offer === 'beta' ? 'Beta' : '' }}</h3>
        <p>{{ price(selected) }} · {{ t('software.period.' + selected.period) }} · {{ t('software.unit.' + selected.unit) }}</p>
        <p v-if="selected.product === 'agrobim'" class="mt-3 text-sm">{{ agroTerms(selected) }}</p>
        <p class="text-sm text-slate-400 my-4">{{ t('software.payment') }}</p>
        <form v-if="!result" class="space-y-4" @submit.prevent="submit">
          <label class="block">{{ t('invoice.form.name') }}<input ref="nameInput" v-model="form.name" required maxlength="255" class="block w-full mt-1 rounded text-black" /></label>
          <label class="block">{{ t('invoice.form.email') }}<input v-model="form.email" required type="email" maxlength="255" class="block w-full mt-1 rounded text-black" /></label>
          <label class="block">{{ t('invoice.form.description') }}<textarea v-model="form.description" maxlength="1000" class="block w-full mt-1 rounded text-black" /></label>
          <p v-if="submitError" role="alert" class="text-red-300">{{ t('software.error') }}</p>
          <button :disabled="sending" class="bg-purple-600 rounded px-4 py-3 disabled:opacity-50">{{ sending ? t('common.sending') : t('software.request') }}</button>
        </form>
        <div v-else role="status" class="mt-4 space-y-3">
          <p>{{ t('software.created') }}</p>
          <p class="font-bold">{{ price(result.invoice.software_snapshot) }}</p>
          <a :href="result.pdf_url" target="_blank" rel="noopener" class="text-purple-300 underline">{{ t('invoice.downloadPdf') }}</a>
        </div>
      </div>
    </div>
  </section>
</template>
<script setup>
import { computed, ref, onMounted, nextTick } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api/http'
import { gbsLinks } from '../data/products'
import RequestOfferModal from './RequestOfferModal.vue'
const { t, locale } = useI18n()
const choices = ref({})
const productName = product => ({ agrobim: 'Agro BiM Digital', ekomplet: 'E-KOMPLET', gbs: 'GBS Platform / GBS Construction' }[product])
const sources = { agrobim: 'https://agrobim.digital/cenovnik', ekomplet: 'https://efaktura.express-web.express/cenovnik', gbs: gbsLinks.pricing }
const packages = ref([]), loadError = ref(false), selected = ref(null), inquiry = ref(null)
const form = ref({ name: '', email: '', description: '' }), result = ref(null), sending = ref(false), submitError = ref(false), nameInput = ref(null)
let opener
const money = (amount, currency) => new Intl.NumberFormat({ sr: 'sr-RS', en: 'en-GB', de: 'de-DE' }[locale.value] || 'sr-RS', { style: 'currency', currency }).format(amount / 100)
function price(plan) {
  if (plan.amount_minor === null) return t('software.custom')
  if (plan.product !== 'gbs') return money(plan.amount_minor, plan.currency)
  if (plan.offer === 'free') return t('software.free')
  return (plan.amount_minor / 100).toLocaleString(locale.value === 'en' ? 'en-GB' : 'de-DE') + ' ' + plan.currency
}
async function load() {
  loadError.value = false
  try { packages.value = (await api.get('/software-packages')).data.packages; for (const product of ['agrobim', 'ekomplet', 'gbs']) for (const group of groups(product)) choices.value[group.key] = group.plans[0].code } catch { loadError.value = true }
}
const gbsInquiry = computed(() => packages.value.find(plan => plan.code === 'gbs-custom'))
function groups(product) {
  const result = new Map()
  for (const plan of packages.value.filter(p => p.product === product && p !== gbsInquiry.value)) {
    const key = product + '-' + plan.name + '-' + plan.offer
    if (!result.has(key)) result.set(key, { key, plans: [] })
    result.get(key).plans.push(plan)
  }
  return [...result.values()]
}
function chosen(group) { return group.plans.find(p => p.code === choices.value[group.key]) || group.plans[0] }
function agroTerms(plan) {
  if (plan.period === 'days15') return t('software.agroListing')
  if (plan.offer === 'custom') return t('software.agroExpert')
  return (plan.areas ? t('software.agroAreas', { count: plan.areas }) : t('software.agroAllAreas')) + ' ' + (plan.assistance_quota ? t('software.agroAssistance', { count: plan.assistance_quota }) : t('software.agroNoAssistance'))
}
async function select(plan) {
  opener = document.activeElement
  selected.value = plan; result.value = null; submitError.value = false
  form.value = { name: '', email: '', description: '' }
  await nextTick(); nameInput.value?.focus()
}
function trapFocus(event) {
  const elements = [...event.currentTarget.querySelectorAll('button:not(:disabled), input, textarea, a[href]')]
  const first = elements[0], last = elements[elements.length - 1]
  if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus() }
  else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus() }
}
function close() { if (!sending.value) { selected.value = null; opener?.focus() } }
async function submit() {
  if (sending.value) return
  sending.value = true; submitError.value = false
  try {
    result.value = (await api.post('/software-invoice-request', { ...form.value, package_code: selected.value.code })).data
  } catch { submitError.value = true } finally { sending.value = false }
}
onMounted(load)
</script>
