<template>
  <div class="flex min-h-screen flex-col overflow-hidden">
    <Header />
    <main class="grow mx-auto w-full max-w-6xl px-4 pb-20 pt-32 sm:px-6 md:pt-40">
      <div class="mx-auto mb-12 max-w-3xl text-center">
        <h1 class="h1 mb-5 text-slate-100">{{ $t('products.title') }}</h1>
        <p class="text-xl text-slate-300">{{ $t('products.intro') }}</p>
      </div>
      <div class="grid gap-8 lg:grid-cols-2">
        <article v-for="product in products" :id="product.id" :key="product.id" class="flex scroll-mt-8 flex-col rounded-2xl border border-slate-700 bg-slate-900/60 p-6 sm:p-8" :aria-labelledby="product.id + '-title'">
          <p class="mb-3 text-sm font-medium text-purple-300">{{ $t('products.' + product.id + '.audience') }}</p>
          <h2 :id="product.id + '-title'" class="h3 mb-4 text-slate-100">{{ product.name }}</h2>
          <p class="mb-6 text-slate-300">{{ $t('products.' + product.id + '.description') }}</p>
          <ul class="mb-8 list-disc space-y-3 pl-5 text-slate-300">
            <li v-for="feature in $tm('products.' + product.id + '.features')" :key="feature">{{ feature }}</li>
          </ul>
          <div class="mt-auto flex flex-col items-start gap-5">
            <template v-if="product.id === 'gbs'">
              <a :href="gbsLinks.register" class="btn w-full bg-purple-600 text-white hover:bg-purple-500 sm:w-auto">{{ $t('software.gbsStart') }} ↗</a>
              <a :href="gbsLinks.pricing" class="text-purple-300 underline">{{ $t('software.packagesLink') }} ↗</a>
              <a :href="gbsLinks.login" class="text-purple-300 underline">{{ $t('software.gbsLogin') }} ↗</a>
            </template>
            <template v-else>
              <p class="text-slate-400">{{ $t('products.note') }}</p>
              <router-link :to="{ path: '/contact', query: { product: product.id } }" class="btn w-full whitespace-normal bg-purple-600 text-center text-white hover:bg-purple-500 sm:w-auto">{{ $t('products.pilot') }}</router-link>
            </template>
            <a :href="product.url" class="text-purple-300 underline underline-offset-4 hover:text-white">{{ $t('products.site') }} <span aria-hidden="true">↗</span></a>
          </div>
        </article>
      </div>
    </main>
    <Footer />
  </div>
</template>

<script setup>
import Header from '../partials/Header.vue'
import Footer from '../partials/Footer.vue'
import { products, gbsLinks } from '../data/products'
</script>
