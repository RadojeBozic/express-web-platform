<template>
  <section class="max-w-6xl mx-auto py-12 px-4 text-white relative">
    <div class="mb-6">
      <h2 class="text-3xl font-bold mb-3">{{ sectionTitle || $t('pricing_global.title') }}</h2>
      <p class="text-slate-400">{{ $t('pricing_global.note') }}</p>
    </div>
    <!-- Pricing list -->
    <ul class="space-y-4">
      <li v-for="item in visibleServices" :key="item.id"
          class="border border-slate-700 rounded p-4 bg-slate-800 shadow hover:border-purple-500 transition">
        <button @click="toggle(item.id - 1)" class="w-full text-left flex flex-col gap-3 sm:flex-row sm:justify-between sm:items-center">
          <div>
            <span class="font-semibold text-white">{{ item.title }}</span>
            <span class="ml-2 text-xs text-purple-400 hover:underline">[{{ $t('pricing_global.more') }}]</span>
          </div>
          <span class="text-sm text-slate-400">{{ item.price }}</span>
        </button>
        <transition name="fade">
          <div v-if="item.open" class="mt-3 text-sm text-slate-300 border-t border-slate-600 pt-3">
            <p class="mb-2">{{ item.description }}</p>
            <button
              @click="openRequestForm(item)"
              class="inline-block px-3 py-1 text-sm bg-purple-600 hover:bg-purple-700 text-white rounded"
            >
              📩 {{ $t('pricing_global.request') }}
            </button>

            <!-- <StripeCheckout /> -->
            <button
              @click="addProductToCart(item, item.id - 1)"
              class="inline-block px-3 py-1 text-sm bg-purple-600 hover:bg-purple-700 text-white rounded"
            >
              {{ $t('pricingPage.addCart') }}
            </button>
           <!--  <button
            @click="handleStripePayment"
            class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded font-semibold text-sm mt-4"
          >
            💳 Testiraj Stripe naplatu
          </button> -->
          </div>
        </transition>
      </li>
    </ul>

    <RequestOfferModal
      :visible="showModal"
      :selectedService="selectedService"
      @close="showModal = false"
    />
  </section>
</template>

<script>
import api from '@/api/http'
import Particles from './Particles.vue'
import RequestOfferModal from './RequestOfferModal.vue'
import StripeCheckout from './StripeCheckout.vue'
import { addToCart } from '../utils/CartService'

export default {
  name: 'PricingDetailed',
  props: { serviceIds: { type: Array, default: () => [] }, sectionTitle: { type: String, default: '' } },
  computed: { visibleServices() { return this.services.filter(item => !this.serviceIds.length || this.serviceIds.includes(item.id)).map(item => ({ ...item, title: this.$t(`pricing_global.services.${item.id}.title`), price: this.$t(`pricing_global.services.${item.id}.price`), description: this.$t(`pricing_global.services.${item.id}.description`) })) } },
  components: {
    Particles,
    RequestOfferModal,
    StripeCheckout

  },
  data() {
    return {
      showModal: false,
      selectedService: '',
      services: Array.from({ length: 23 }, (_, i) => {
        const id = i + 1
        return {
          id,
          title: this.$t(`pricing_global.services.${id}.title`),
          price: this.$t(`pricing_global.services.${id}.price`),
          description: this.$t(`pricing_global.services.${id}.description`),
          open: false
        }
      })
    }
  },
  methods: {
    toggle(index) {
      this.services[index].open = !this.services[index].open
    },
    openRequestForm(service) {
      this.selectedService = service.title
      this.showModal = true
    },
    addProductToCart(item, index) {
      addToCart({
        id: `svc-${index + 1}`,
        variantKey: this.$i18n?.locale || 'sr',
        name: item.title,
        price: this.getPriceNumber(item.price),
        quantity: 1
      })
      alert(`Dodato u korpu: ${item.title}`)
    },
    getPriceNumber(priceString) {
      // Pretvara "od 20 € godišnje" u broj (npr. 20 * 100 = 2000 centi)
      const raw = (priceString || '').toString().replace(/\s/g, '')
      const m = raw.match(/(\d+([.,]\d{1,2})?)/)
      if (!m) return 0
      const normalized = m[1].replace(',', '.')
      return Math.round(parseFloat(normalized) * 100) || 0
    },
    async handleStripePayment() {
      try {
        const token = 'tok_visa'

        const res = await api.post('/stripe/checkout', {
          amount: 3000,
          currency: 'eur',
          description: 'Premium plan test',
          plan: 'premium',
          token
        }, {
          headers: {
            Authorization: `Bearer ${localStorage.getItem('token')}`
          }
        })

        alert('✅ Plaćanje uspešno: ' + res.data.charge.id)
      } catch (err) {
        console.error('❌ Stripe greška:', err)
        alert('❌ Plaćanje nije uspelo.')
      }
    }
  }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: all 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
  transform: translateY(-5px);
}
</style>