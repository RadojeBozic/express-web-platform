<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api/http'

const { t, locale } = useI18n()
const email = ref('')
const busy = ref(false)
const outcome = ref('')

async function subscribe() {
  if (busy.value) return
  busy.value = true
  outcome.value = ''
  try {
    await api.post('/newsletter/subscribe', { email: email.value.trim(), locale: locale.value })
    outcome.value = 'received'
    email.value = ''
  } catch (error) {
    outcome.value = error.response?.status === 429 ? 'limited' : error.response?.status === 422 ? 'invalid' : 'error'
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section id="newsletter-signup" class="mx-auto max-w-7xl px-6 pb-16 lg:px-8" aria-labelledby="newsletter-title">
    <div class="rounded-2xl border border-purple-500/30 bg-slate-900 p-6 sm:p-10">
      <h2 id="newsletter-title" class="text-2xl font-bold text-white sm:text-3xl">{{ t('newsletter.title') }}</h2>
      <p id="newsletter-description" class="mt-4 max-w-2xl text-slate-300">{{ t('newsletter.description') }}</p>
      <form class="mt-6 max-w-2xl" @submit.prevent="subscribe">
        <label for="newsletter-email" class="mb-2 block text-sm font-medium text-slate-200">{{ t('newsletter.email') }}</label>
        <div class="flex flex-col gap-3 sm:flex-row">
          <input id="newsletter-email" v-model="email" name="email" type="email" autocomplete="email" maxlength="254" required class="form-input min-w-0 grow rounded-lg" aria-describedby="newsletter-description newsletter-note" :disabled="busy" />
          <button type="submit" class="rounded-lg bg-purple-600 px-6 py-3 font-semibold text-white transition hover:bg-purple-500 disabled:opacity-60" :disabled="busy" :aria-busy="busy">{{ t(busy ? 'newsletter.sending' : 'newsletter.submit') }}</button>
        </div>
        <p id="newsletter-note" class="mt-3 text-sm text-slate-400">{{ t('newsletter.note') }}</p>
        <p v-if="outcome" :role="outcome === 'received' ? 'status' : 'alert'" class="mt-4 text-slate-200">{{ t('newsletter.' + outcome) }}</p>
      </form>
    </div>
  </section>
</template>
