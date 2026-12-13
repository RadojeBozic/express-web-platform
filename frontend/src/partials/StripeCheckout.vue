<template>
  <div class="max-w-md mx-auto bg-white p-6 rounded shadow text-black">
    <h2 class="text-xl font-semibold mb-4">💳 Plaćanje</h2>

    <form @submit.prevent="handleSubmit">
      <div id="card-element" class="mb-4"></div>

      <button
        type="submit"
        class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2 rounded"
        :disabled="processing"
      >
        {{ processing ? 'Obrada...' : 'Plati 30 €' }}
      </button>

      <p v-if="error" class="text-red-500 text-sm mt-2">⚠️ {{ error }}</p>
      <p v-if="success" class="text-green-600 text-sm mt-2">✅ {{ success }}</p>
    </form>
  </div>
</template>

<script>
import { loadStripe } from '@stripe/stripe-js'
import api from '@/api/http'

export default {
  name: 'StripeCheckout',
  data() {
    return {
      stripe: null,
      elements: null,
      card: null,
      error: '',
      success: '',
      processing: false
    }
  },
  async mounted() {
    if (!import.meta.env.DEV) return
    const key = import.meta.env.VITE_STRIPE_TEST_PUBLISHABLE_KEY
    if (!key?.startsWith('pk_test_')) {
      this.error = 'Configure a Stripe test publishable key for local testing.'
      return
    }
    this.stripe = await loadStripe(key)
    if (!this.stripe) return
    this.elements = this.stripe.elements()
    this.card = this.elements.create('card')
    this.card.mount('#card-element')
  },
  methods: {
    async handleSubmit() {
      if (!import.meta.env.DEV || !this.stripe || this.processing) return
      this.processing = true
      this.error = ''
      this.success = ''

      const { token, error } = await this.stripe.createToken(this.card)

      if (error) {
        this.error = error.message
        this.processing = false
        return
      }

      try {
        const { data } = await api.post('/stripe/checkout', {
          amount: 3000, currency: 'eur', description: 'Local Premium plan test',
          plan: 'premium', token: token.id,
        })

        if (data.success) {
          this.success = 'Plaćanje uspešno! ✅'
        } else {
          this.error = data.error || 'Greška pri naplati.'
        }
      } catch (err) {
        this.error = 'Server greška. Pokušajte ponovo.'
      } finally {
        this.processing = false
      }
    }
  }
}
</script>
