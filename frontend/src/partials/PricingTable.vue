<template>
  <div data-web-packages :lang="locale">
    <div class="flex flex-wrap items-center gap-2 mb-7" role="group" :aria-label="t('webPackages.period')">
      <button v-for="value in ['month','year']" :key="value" type="button" :aria-pressed="period === value" :class="period === value ? 'bg-purple-600 text-white' : 'bg-slate-800 text-slate-300'" class="rounded-xl px-5 py-3 font-medium" @click="period = value">{{ t('webPackages.periods.' + value) }}</button>
    </div>
    <p v-if="loadError" role="alert" class="mb-6 text-red-300">{{ t('webPackages.error') }} <button class="underline" @click="load">{{ t('webPackages.retry') }}</button></p>
    <p v-else-if="!plans.length" role="status" class="text-slate-400">{{ t('webPackages.loading') }}</p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 lg:gap-6 items-stretch">
      <article v-for="plan in plans" :key="plan.code" :data-web-plan="plan.code" :class="plan.key === 'pro' ? 'border-purple-400 bg-purple-500/10 ring-1 ring-purple-400' : 'border-slate-700 bg-slate-900'" class="flex min-w-0 flex-col rounded-2xl border p-5 lg:p-7">
        <h3 class="text-xl font-semibold uppercase tracking-wide text-purple-200">{{ planName(plan) }}</h3>
        <p class="mt-5 mb-2"><strong class="text-4xl font-bold tracking-tight text-white">{{ money(tariff(plan).total_cents) }}</strong><span class="block mt-2 text-sm text-slate-300">{{ t('webPackages.per.' + period) }}</span></p>
        <div class="mb-5 min-h-24 text-sm text-slate-400">
          <template v-if="period === 'year'"><p>{{ t('webPackages.monthlyEquivalent', { price: money(tariff(plan).unit_price_cents) }) }}</p><p class="mt-2 text-teal-300">{{ t('webPackages.savingsAmount', { price: money(tariff(plan).savings_cents) }) }}</p><p class="mt-2">{{ t('webPackages.annualPayment') }}</p></template>
          <p v-else>{{ t('webPackages.monthlyPayment') }}</p>
        </div>
        <p class="mb-6 font-medium text-slate-200">{{ t('webPackages.plans.' + plan.key + '.description') }}</p>
        <div class="mt-auto grid gap-3">
          <button type="button" class="w-full whitespace-normal rounded-lg border border-slate-600 px-3 py-3 hover:bg-slate-800" @click="open(plan, 'details')">{{ t('webPackages.details') }}</button>
          <button type="button" class="w-full whitespace-normal rounded-lg bg-purple-600 px-3 py-3 font-medium text-white hover:bg-purple-500" @click="open(plan, 'request')">{{ t('webPackages.request') }}</button>
        </div>
      </article>
    </div>
    <div v-if="plans.length" class="mt-10 overflow-hidden rounded-2xl border border-slate-700">
      <table class="w-full table-fixed text-xs sm:text-sm">
        <caption class="bg-slate-900 p-4 text-left text-lg font-semibold text-white">{{ t('webPackages.comparison') }}</caption>
        <thead class="bg-slate-800 text-slate-100"><tr><th scope="col" class="w-[34%] p-2 sm:p-4 text-left">{{ t('webPackages.feature') }}</th><th v-for="plan in plans" :key="plan.code" scope="col" :class="plan.key === 'pro' ? 'text-purple-200' : ''" class="break-words p-2 sm:p-4">{{ planName(plan) }}</th></tr></thead>
        <tbody><tr v-for="key in featureKeys" :key="key" class="border-t border-slate-800"><th scope="row" class="break-words p-2 sm:p-4 text-left font-medium text-slate-300">{{ t('webPackages.features.' + key) }}</th><td v-for="plan in plans" :key="plan.code" class="break-words p-2 sm:p-4 text-center text-slate-300" :class="plan.key === 'pro' ? 'bg-purple-500/5' : ''"><span v-if="plan.features[key] === 'included'" class="text-teal-300" role="img" :aria-label="t('webPackages.values.included')">✓</span><span v-else>{{ t('webPackages.values.' + plan.features[key]) }}</span></td></tr></tbody>
      </table>
    </div>
    <WebPackageDialog v-if="selected" :title="t('webPackages.' + (mode === 'details' ? 'detailsTitle' : 'requestTitle'), { plan: planName(selected) })" :busy="sending" @close="selected = null">
      <template v-if="mode === 'details'">
        <p class="text-lg text-purple-200 mb-5">{{ t('webPackages.plans.' + selected.key + '.description') }}</p>
        <h4 class="font-semibold mb-2">{{ t('webPackages.audience') }}</h4><p class="text-slate-300 mb-6">{{ t('webPackages.plans.' + selected.key + '.audience') }}</p>
        <h4 class="font-semibold mb-3">{{ t('webPackages.included') }}</h4>
        <ul class="list-disc pl-5 space-y-2 mb-6 text-slate-300"><li v-for="key in includedKeys(selected)" :key="key">{{ t('webPackages.features.' + key) }}<span v-if="!['included'].includes(selected.features[key])"> — {{ t('webPackages.values.' + selected.features[key]) }}</span></li></ul>
        <h4 class="font-semibold mb-3">{{ t('webPackages.additional') }}</h4>
        <ul v-if="additionalKeys(selected).length" class="list-disc pl-5 mb-6 space-y-2 text-slate-300"><li v-for="key in additionalKeys(selected)" :key="key">{{ t('webPackages.features.' + key) }}</li></ul><p v-else class="mb-6 text-slate-300">{{ t('webPackages.noListedExtras') }}</p>
      </template>
      <div v-if="!result" class="rounded-xl bg-slate-800 p-4 mb-5">
        <label class="block text-sm font-medium">{{ t('webPackages.period') }}<select v-model="period" :disabled="sending" class="mt-2 w-full rounded-lg border-slate-600 bg-slate-900 text-white"><option value="month">{{ t('webPackages.periods.month') }}</option><option value="year">{{ t('webPackages.periods.year') }}</option></select></label>
        <dl class="mt-4 space-y-3 text-sm"><div class="flex flex-wrap justify-between gap-2"><dt>{{ t('webPackages.months') }}</dt><dd>{{ tariff(selected).months }}</dd></div><div class="flex flex-wrap justify-between gap-2"><dt>{{ t('webPackages.unitPrice') }}</dt><dd>{{ money(tariff(selected).unit_price_cents) }}</dd></div><div v-if="period === 'year'" class="flex flex-wrap justify-between gap-2 text-teal-300"><dt>{{ t('webPackages.savings') }}</dt><dd>{{ money(tariff(selected).savings_cents) }}</dd></div><div class="border-t border-slate-600 pt-3"><dt>{{ t('webPackages.total') }}</dt><dd class="text-2xl font-bold text-white mt-2">{{ money(tariff(selected).total_cents) }}</dd></div></dl>
        <p class="text-sm mt-4 text-slate-300">{{ t('webPackages.' + (period === 'year' ? 'annualPayment' : 'monthlyPayment')) }}</p>
        <p class="text-xs mt-3 text-slate-400">{{ t('webPackages.rsdEquivalent') }}: {{ money(Math.round(tariff(selected).total_cents * rate), 'RSD') }} · 1 EUR = {{ rate }} RSD</p>
      </div>
      <button v-if="mode === 'details'" type="button" class="w-full rounded-lg bg-purple-600 py-3 px-4 font-semibold hover:bg-purple-500" @click="mode = 'request'; focusName()">{{ t('webPackages.request') }}</button>
      <form v-else-if="!result" novalidate class="space-y-5" @submit.prevent="submit">
        <p class="text-sm text-slate-400">{{ t('webPackages.payment') }}</p>
        <label class="block text-sm">{{ t('webPackages.buyer') }}<input ref="nameInput" data-initial-focus v-model="form.name" required maxlength="255" autocomplete="organization" :aria-invalid="!!errors.name" :aria-describedby="errors.name ? 'web-error-name' : undefined" class="block mt-2 w-full rounded-lg border-slate-600 bg-slate-800 text-white" /><span v-if="errors.name" id="web-error-name" class="block mt-2 text-red-300" role="alert">{{ firstError(errors.name) }}</span></label>
        <label class="block text-sm">{{ t('webPackages.email') }}<input v-model="form.email" required type="email" maxlength="255" autocomplete="email" :aria-invalid="!!errors.email" :aria-describedby="errors.email ? 'web-error-email' : undefined" class="block mt-2 w-full rounded-lg border-slate-600 bg-slate-800 text-white" /><span v-if="errors.email" id="web-error-email" class="block mt-2 text-red-300" role="alert">{{ firstError(errors.email) }}</span></label>
        <label class="block text-sm">{{ t('webPackages.note') }}<textarea v-model="form.description" maxlength="1000" rows="3" :aria-invalid="!!errors.description" class="block mt-2 w-full rounded-lg border-slate-600 bg-slate-800 text-white" /><span v-if="errors.description" class="block mt-2 text-red-300" role="alert">{{ firstError(errors.description) }}</span></label>
        <p v-for="field in ['package_code','period','locale']" :key="field" v-show="errors[field]" class="text-red-300 text-sm" role="alert">{{ firstError(errors[field]) }}</p>
        <p v-if="submitError" class="text-red-300 text-sm" role="alert">{{ t('webPackages.error') }}</p>
        <button type="submit" :disabled="sending" class="w-full whitespace-normal rounded-lg bg-purple-600 py-3 px-4 font-semibold disabled:opacity-50 hover:bg-purple-500">{{ sending ? t('webPackages.sending') : t('webPackages.request') }}</button>
      </form>
      <div v-else role="status" class="space-y-5">
        <p>{{ t('webPackages.created') }}</p><p class="text-lg font-semibold">{{ result.invoice.software_snapshot.name }} · {{ t('webPackages.periods.' + result.invoice.software_snapshot.period) }}</p>
        <p>{{ result.invoice.software_snapshot.months }} × {{ money(result.invoice.software_snapshot.unit_price_cents) }} = <strong>{{ money(result.invoice.software_snapshot.amount_minor) }}</strong></p>
        <a ref="downloadLink" :href="result.pdf_url" target="_blank" rel="noopener" class="inline-block rounded-lg bg-purple-600 py-3 px-4 font-semibold hover:bg-purple-500">{{ t('webPackages.download') }}</a>
      </div>
    </WebPackageDialog>
  </div>
</template>
<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api/http'
import WebPackageDialog from './WebPackageDialog.vue'
const { t, locale } = useI18n()
const plans = ref([]), rate = ref(0), period = ref('year'), selected = ref(null), mode = ref('details')
const loadError = ref(false), sending = ref(false), result = ref(null), errors = ref({}), submitError = ref(false), nameInput = ref(null), downloadLink = ref(null)
const form = ref({ name: '', email: '', description: '' })
const featureKeys = computed(() => Object.keys(plans.value[0]?.features || {}))
const planName = plan => t('webPackages.plans.' + plan.key + '.name')
const tariff = plan => plan.tariffs[period.value]
const money = (value, currency = 'EUR') => new Intl.NumberFormat({ sr: 'sr-RS', en: 'en-GB', de: 'de-DE' }[locale.value] || 'sr-RS', { style: 'currency', currency, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value / 100)
const includedKeys = plan => Object.keys(plan.features).filter(key => !['no', 'extra'].includes(plan.features[key]))
const additionalKeys = plan => Object.keys(plan.features).filter(key => plan.features[key] === 'extra')
const firstError = error => Array.isArray(error) ? error[0] : error
async function load() {
  loadError.value = false
  try { const { data } = await api.get('/web-packages'); plans.value = data.plans; rate.value = data.exchange_rate } catch { loadError.value = true }
}
function open(plan, target) { selected.value = plan; mode.value = target; result.value = null; errors.value = {}; submitError.value = false; form.value = { name: '', email: '', description: '' }; if (target === 'request') focusName() }
async function focusName() { await nextTick(); nameInput.value?.focus() }
async function submit() {
  if (sending.value) return
  errors.value = {}; submitError.value = false
  if (!form.value.name.trim()) errors.value.name = t('webPackages.validation.name')
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email.trim())) errors.value.email = t('webPackages.validation.email')
  if (Object.keys(errors.value).length) return
  sending.value = true
  try {
    const { data } = await api.post('/web-invoice-request', { package_code: selected.value.code, period: period.value, name: form.value.name.trim(), email: form.value.email.trim(), description: form.value.description.trim() || null, locale: locale.value })
    result.value = data; await nextTick(); downloadLink.value?.focus()
  } catch (error) {
    if (error.response?.status === 422) errors.value = error.response.data.errors || {}
    else submitError.value = true
  } finally { sending.value = false }
}
onMounted(load)
</script>
