<template>
  <div class="flex min-h-screen flex-col overflow-hidden supports-[overflow:clip]:overflow-clip">
    <Header />

    <main class="grow">
      <Hero />
      <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6" aria-labelledby="home-products-title">
        <div class="rounded-2xl border border-slate-700 bg-slate-900/60 p-6 text-center sm:p-10">
          <h2 id="home-products-title" class="h3 mb-4 text-slate-100">{{ $t('products.homeTitle') }}</h2>
          <p class="mx-auto mb-6 max-w-2xl text-slate-300">{{ $t('products.homeText') }}</p>
          <router-link to="/pricing#softverski-paketi" class="btn mb-3 mr-3 bg-slate-800 text-white hover:bg-slate-700 whitespace-normal">{{ $t('pricingPage.allPrices') }}</router-link>
          <router-link to="/products" class="btn bg-purple-600 text-white hover:bg-purple-500">{{ $t('products.explore') }}</router-link>
          <p class="mt-4"><a :href="gbsLinks.register" class="text-purple-300 underline">GBS Platform · {{ $t('software.gbsStart') }} ↗</a></p>
        </div>
      </section>
      <Clients />
      <Features />
      <Features02 />
      <Testimonials />
      <Cta />
    </main>

    <ChatWidget />
    <Footer />
  </div>
</template>

<script>
import { gbsLinks } from '../data/products'
import Header from '../partials/Header.vue'
import Hero from '../partials/Hero.vue'
import Clients from '../partials/Clients.vue'
import Features from '../partials/Features.vue'
import Features02 from '../partials/Features02.vue'
import Testimonials from '../partials/Testimonials.vue'
import Cta from '../partials/Cta.vue'
import ChatWidget from '../partials/ChatWidget.vue'
import Footer from '../partials/Footer.vue'

export default {
  name: 'Home',
  data: () => ({ gbsLinks }),
  components: {
    Header,
    Hero,
    Clients,
    Features,
    Features02,
    Testimonials,
    Cta,
    ChatWidget,
    Footer,
  },
}
</script>
