<template>
  <div class="min-h-dvh bg-slate-900 text-white"><Header />
    <main class="max-w-3xl mx-auto px-4 pt-28 pb-24" data-service-checkout>
      <h1 class="text-3xl font-bold mb-8">{{ t('checkout.title') }}</h1>
      <p v-if="!cart.length">{{ t('checkout.empty') }}</p>
      <template v-else>
        <p v-if="catalogError" role="alert" class="mb-4 text-red-300">{{ t('serviceCatalog.unavailable') }} <button class="underline" @click="refreshCatalog(true)">{{ t('webPackages.retry') }}</button></p>
        <p v-else-if="!catalogReady" role="status">{{ t('serviceCatalog.loading') }}</p>
        <article v-for="item in cart" :key="item.id" :data-cart-code="item.service_code" class="mb-4 rounded bg-slate-800 p-4 min-w-0">
          <h2 class="text-lg font-semibold break-words">{{ item.names?.[locale] || item.name }}</h2>
          <p class="text-sm text-slate-300">{{ item.service_code }}</p>
          <template v-if="item.status === 'ready'">
            <p>{{ item.quantity }} × {{ serviceMoney(item.price, locale, 2) }} · {{ t('serviceCatalog.units.' + item.unit) }} · {{ t('serviceCatalog.periods.' + item.period) }}</p>
            <p class="mt-2 font-bold text-purple-300">{{ serviceMoney(item.price * item.quantity, locale, 2) }}</p>
          </template>
          <p v-else class="text-amber-300" role="status">{{ t('serviceCatalog.status.' + (item.status || 'loading')) }}</p>
          <p v-if="item.previous" class="mt-2 text-sm text-slate-400">{{ t('serviceCatalog.previous') }}: {{ item.previous.name }} · {{ legacyMoney(item.previous.price) }} · {{ t('serviceCatalog.previousPeriod') }}</p>
          <div class="flex flex-wrap items-center gap-3 mt-3">
            <button v-if="item.status === 'ready' || item.status === 'invalid'" @click="updateQuantity(item.id, '', item.quantity - 1)" class="rounded bg-slate-700 px-3 py-1" :aria-label="t('checkout.decrease')">−</button>
            <span>{{ item.quantity }}</span>
            <button v-if="item.status === 'ready' || item.status === 'invalid'" @click="updateQuantity(item.id, '', item.quantity + 1)" :disabled="item.quantity >= item.max_quantity" class="rounded bg-slate-700 px-3 py-1 disabled:opacity-50" :aria-label="t('checkout.increase')">+</button>
            <button @click="removeFromCart(item.id)" class="text-red-300">{{ t('checkout.remove') }}</button>
            <button v-if="item.status === 'quote' || item.status === 'unknown'" @click="inquiry = item" class="text-purple-300 underline">{{ t('pricing_global.request') }}</button>
          </div>
        </article>
        <div v-if="reviewRequired && catalogReady" class="rounded border border-amber-500 bg-slate-800 p-4 my-5" role="status"><p>{{ t('serviceCatalog.review') }}</p><button @click="acknowledgePrices" class="mt-3 rounded bg-purple-600 px-4 py-2">{{ t('serviceCatalog.confirm') }}</button></div>
        <p v-if="excludedItems.length" class="mb-4 text-amber-300">{{ t('serviceCatalog.excluded') }}</p>
        <p v-if="catalogReady" class="text-right text-xl font-bold">{{ t('checkout.total') }}: {{ serviceMoney(totalPrice, locale, 2) }}</p>
        <p class="mt-5 text-sm text-slate-300">{{ t('serviceCatalog.payment') }}</p>
        <button :disabled="!canSubmit" @click="showInvoiceModal = true" class="mt-4 w-full rounded bg-green-600 px-4 py-3 font-semibold disabled:opacity-40">{{ t('checkout.invoice_request') }}</button>
      </template>
    </main>
    <InvoiceModal :visible="showInvoiceModal" :items="billableItems" :amount="totalPrice" @close="showInvoiceModal = false" />
    <RequestOfferModal :visible="!!inquiry" :selected-service="inquiry?.names?.[locale] || inquiry?.name || ''" :service-code="inquiry?.status === 'quote' ? inquiry.service_code : undefined" @close="inquiry = null" />
    <Footer />
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import Header from '@/partials/Header.vue'
import Footer from '@/partials/Footer.vue'
import InvoiceModal from '@/partials/InvoiceModal.vue'
import RequestOfferModal from '@/partials/RequestOfferModal.vue'
import { useCart } from '@/utils/CartService'
import { serviceMoney } from '@/utils/ServiceCatalog'
const { t, locale } = useI18n()
const { cart, billableItems, excludedItems, reviewRequired, catalogReady, catalogError, canSubmit, totalPrice, refreshCatalog, acknowledgePrices, removeFromCart, updateQuantity } = useCart()
const showInvoiceModal = ref(false), inquiry = ref(null)
const legacyMoney = value => value !== null && value !== undefined && Number.isFinite(Number(value)) ? new Intl.NumberFormat('sr-RS', { style: 'currency', currency: 'EUR' }).format(Number(value) / 100) : '—'
onMounted(() => refreshCatalog(true))
</script>
