<template>
  <section id="software-packages" class="max-w-6xl mx-auto px-4 py-12 text-white" aria-labelledby="software-title">
    <h2 id="software-title" class="h2 mb-4">{{ t('software.title') }}</h2>
    <p class="text-slate-400 mb-6">{{ t('software.payment') }}</p>
    <p v-if="loadError" role="alert">{{ t('software.error') }} <button class="underline" @click="load">{{ t('software.retry') }}</button></p>
    <div v-for="product in ['ekomplet', 'gbs']" :key="product" class="mb-12">
      <h3 class="text-2xl font-semibold mb-3">{{ product === 'ekomplet' ? 'E-KOMPLET' : 'GBS Platform / GBS Construction' }}</h3>
      <p class="text-slate-400 mb-2">{{ t('software.' + product + 'Note') }}</p>
      <a :href="sources[product]" target="_blank" rel="noopener noreferrer" class="text-purple-400 underline">{{ t('software.source') }}</a>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6">
        <article v-for="plan in packages.filter(p => p.product === product)" :key="plan.code" class="min-w-0 flex flex-col border border-slate-700 rounded-lg bg-slate-800 p-5">
          <h4 class="text-xl font-semibold">{{ plan.name === 'custom' ? t('software.custom') : plan.name }} <span v-if="plan.offer === 'beta'" class="text-purple-300">Beta</span></h4>
          <p class="text-2xl font-bold my-3">{{ plan.amount_minor === null ? t('software.custom') : money(plan.amount_minor, plan.currency) }}</p>
          <p>{{ t('software.period.' + plan.period) }} · {{ t('software.unit.' + plan.unit) }}</p>
          <p v-if="plan.capacity" class="mt-2">{{ t('software.capacity', { count: plan.capacity }) }}</p>
          <p v-if="plan.offer === 'beta'" class="mt-3 text-purple-300 text-sm">{{ t('software.betaNote') }}</p>
          <p class="my-3 text-sm text-slate-400">{{ t('software.tax') }}</p>
          <button v-if="plan.billable" class="mt-auto bg-purple-600 hover:bg-purple-700 rounded px-4 py-3" @click="select(plan)">{{ t('software.request') }}</button>
          <button v-else class="mt-auto bg-slate-700 hover:bg-slate-600 rounded px-4 py-3" @click="inquiry = plan">{{ t('software.inquiry') }}</button>
        </article>
      </div>
    </div>
    <RequestOfferModal :key="inquiry?.code" :visible="!!inquiry" :selectedService="inquiry ? `${inquiry.product === 'gbs' ? 'GBS Platform' : 'E-KOMPLET'} — ${t('software.custom')}` : ''" @close="inquiry = null" />
    <div v-if="selected" class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4" @keydown.esc="close" @keydown.tab="trapFocus">
      <div role="dialog" aria-modal="true" aria-labelledby="software-dialog-title" class="relative bg-slate-900 rounded-lg p-6 w-full max-w-lg max-h-[90dvh] overflow-y-auto">
        <button class="absolute right-3 top-2 text-2xl" :aria-label="t('software.close')" @click="close">×</button>
        <h3 id="software-dialog-title" class="text-xl font-bold mb-4">{{ selected.product === 'ekomplet' ? 'E-KOMPLET' : 'GBS Platform' }} {{ selected.name }} {{ selected.offer === 'beta' ? 'Beta' : '' }}</h3>
        <p>{{ money(selected.amount_minor, selected.currency) }} · {{ t('software.period.' + selected.period) }} · {{ t('software.unit.' + selected.unit) }}</p>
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
          <p class="font-bold">{{ money(result.invoice.software_snapshot.amount_minor, result.invoice.software_snapshot.currency) }}</p>
          <a :href="result.pdf_url" target="_blank" rel="noopener" class="text-purple-300 underline">{{ t('invoice.downloadPdf') }}</a>
        </div>
      </div>
    </div>
  </section>
</template>
<script setup>
import { ref, onMounted, nextTick } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api/http'
import RequestOfferModal from './RequestOfferModal.vue'
const { t, locale } = useI18n()
const sources = { ekomplet: 'https://efaktura.express-web.express/cenovnik', gbs: 'https://gbsplatform.net/pricing' }
const packages = ref([]), loadError = ref(false), selected = ref(null), inquiry = ref(null)
const form = ref({ name: '', email: '', description: '' }), result = ref(null), sending = ref(false), submitError = ref(false), nameInput = ref(null)
let opener
const money = (amount, currency) => new Intl.NumberFormat({ sr: 'sr-RS', en: 'en-GB', de: 'de-DE' }[locale.value] || 'sr-RS', { style: 'currency', currency }).format(amount / 100)
async function load() {
  loadError.value = false
  try { packages.value = (await api.get('/software-packages')).data.packages } catch { loadError.value = true }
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
