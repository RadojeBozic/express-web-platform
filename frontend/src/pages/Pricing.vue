<template>
  <div class="pricing-page min-h-screen bg-slate-950 text-slate-100">
    <Header />
    <main class="pt-32 md:pt-40">
      <div class="max-w-6xl mx-auto px-4 pb-10 sm:px-6">
        <p class="text-sm font-semibold uppercase tracking-widest text-purple-300 mb-4">EXPRESS WEB</p>
        <h1 class="text-4xl md:text-6xl font-bold tracking-tight max-w-3xl mb-5">{{ $t('pricingPage.title') }}</h1>
        <p class="text-lg text-slate-400 max-w-2xl">{{ $t('pricingPage.intro') }}</p>
        <nav class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 mt-8 rounded-2xl border border-slate-800 bg-slate-900 p-3" :aria-label="$t('pricingPage.navigation')">
          <a v-for="(section, index) in sections" :key="section.id" :href="'#' + section.id" class="rounded-xl p-3 text-sm font-medium hover:bg-purple-500/15 hover:text-purple-200 transition"><span class="block text-xs text-purple-400 mb-1">0{{ index + 1 }}</span>{{ $t('pricingPage.' + section.key) }}</a>
        </nav>
      </div>
      <SoftwarePackages />
      <section id="web-paketi" class="pricing-section max-w-6xl mx-auto px-4 py-12 sm:px-6" aria-labelledby="web-plans-title">
        <h2 id="web-plans-title" class="text-3xl font-bold mb-3">{{ $t('pricingPage.webPlans') }}</h2>
        <p class="text-slate-400 mb-8">{{ $t('pricingPage.webPlansNote') }}</p>
        <PricingTable />
      </section>
      <div id="web-usluge" class="pricing-section"><PricingDetailed :service-ids="webIds" :section-title="$t('pricingPage.web')" /></div>
      <div id="podrska" class="pricing-section"><PricingDetailed :service-ids="[19,20]" :section-title="$t('pricingPage.support')" /></div>
      <div id="digitalne-usluge" class="pricing-section"><PricingDetailed :service-ids="[18,21,22,23]" :section-title="$t('pricingPage.digital')" /></div>
    </main>
    <Footer />
  </div>
</template>
<script setup>
import Header from '../partials/Header.vue'
import Footer from '../partials/Footer.vue'
import SoftwarePackages from '../partials/SoftwarePackages.vue'
import PricingTable from '../partials/PricingTable.vue'
import PricingDetailed from '../partials/PricingDetailed.vue'
const webIds = Array.from({ length: 17 }, (_, i) => i + 1)
const sections = [{id:'softverski-paketi',key:'software'},{id:'web-paketi',key:'webPlans'},{id:'web-usluge',key:'web'},{id:'podrska',key:'support'},{id:'digitalne-usluge',key:'digital'}]
</script>
<style>
.pricing-section, #softverski-paketi { scroll-margin-top: 2rem; }
.pricing-page button:focus-visible, .pricing-page a:focus-visible { outline: 2px solid #c4b5fd; outline-offset: 4px; }
</style>
