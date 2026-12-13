<template>
  <div v-if="visible" role="dialog" aria-modal="true" :aria-label="t('invoice.title')" class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-3 sm:p-6">
    <section class="relative max-h-[90dvh] w-full max-w-xl overflow-y-auto rounded-lg bg-slate-800 p-5 text-white sm:p-7">
      <button :disabled="loading" @click="close" :aria-label="t('webPackages.close')" class="absolute right-3 top-2 p-2">×</button>
      <h2 class="mb-5 pr-7 text-2xl font-bold">{{ t('invoice.title') }}</h2>
      <form v-if="!result" @submit.prevent="submitForm" class="space-y-4">
        <label class="block">{{ t('invoice.form.name') }}<input v-model="form.name" required maxlength="255" class="mt-1 w-full rounded px-3 py-2 text-black" /></label>
        <label class="block">{{ t('invoice.form.email') }}<input v-model="form.email" required type="email" maxlength="255" class="mt-1 w-full rounded px-3 py-2 text-black" /></label>
        <p>{{ t('invoice.form.currency') }}: RSD</p>
        <label class="block">{{ t('invoice.form.description') }}<textarea v-model="form.description" maxlength="1000" rows="3" class="mt-1 w-full rounded px-3 py-2 text-black" /></label>
        <ul class="space-y-3 rounded bg-slate-900 p-3"><li v-for="item in items" :key="item.service_code">{{ item.names?.[locale] || item.name }} · {{ item.quantity }} {{ t('serviceCatalog.units.' + item.unit) }} · {{ t('serviceCatalog.periods.' + item.period) }}<br>{{ serviceMoney(item.price, locale, 2) }} × {{ item.quantity }} = {{ serviceMoney(item.price * item.quantity, locale, 2) }}</li></ul>
        <p class="text-xl font-bold">{{ t('checkout.total') }}: {{ serviceMoney(amount, locale, 2) }}</p>
        <p class="text-sm text-slate-300">{{ t('serviceCatalog.payment') }}</p>
        <p v-if="error" role="alert" class="text-red-300">{{ error }}</p>
        <button :disabled="loading || !cart.canSubmit.value" type="submit" class="w-full rounded bg-green-600 p-3 font-semibold disabled:opacity-40">{{ t(loading ? 'common.sending' : 'invoice.submit') }}</button>
      </form>
      <div v-else role="status" class="space-y-4"><p>{{ t('software.created') }}</p><p class="text-2xl font-bold">{{ serviceMoney(result.invoice.total_cents, locale, 2) }}</p><ul class="text-sm space-y-2"><li v-for="item in result.invoice.items" :key="item.service_code">{{ item.name }} · {{ item.qty }} {{ item.unit_label }} · {{ item.period_label }}</li></ul><a :href="result.pdf_url" target="_blank" rel="noopener" class="text-purple-300 underline">{{ t('invoice.downloadPdf') }}</a></div>
      <hr class="my-5 border-slate-700" /><div class="text-xs text-slate-400"><p>{{ t('invoice.issuer.name') }}</p><p>{{ t('invoice.issuer.address') }}</p><p>{{ t('invoice.issuer.ids') }}</p><p>{{ t('invoice.issuer.account') }}</p></div>
    </section>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api/http'
import { useCart } from '@/utils/CartService'
import { serviceMoney } from '@/utils/ServiceCatalog'
const props = defineProps({ visible: Boolean, items: { type: Array, default: () => [] }, amount: Number })
const emit = defineEmits(['close', 'clear-cart'])
const { t, locale } = useI18n()
const cart = useCart(), form = ref({ name: '', email: '', description: '' }), loading = ref(false), result = ref(null), error = ref('')
function close() { if (loading.value) return; result.value = null; error.value = ''; form.value = { name: '', email: '', description: '' }; emit('close') }
async function submitForm() {
  if (loading.value) return
  loading.value = true; error.value = ''
  try {
    await cart.refreshCatalog(true)
    if (!cart.canSubmit.value) { error.value = t('serviceCatalog.review'); return }
    const { data } = await api.post('/invoice-request', { ...cart.orderPayload(), name: form.value.name.trim(), email: form.value.email.trim(), description: form.value.description.trim() || null, locale: locale.value })
    result.value = data; cart.clearPurchased()
  } catch (e) {
    if (e.response?.status === 409) { await cart.refreshCatalog(true); error.value = t('serviceCatalog.review') }
    else error.value = Object.values(e.response?.data?.errors || {}).flat()[0] || t('invoice.alert.error')
  } finally { loading.value = false }
}
</script>
