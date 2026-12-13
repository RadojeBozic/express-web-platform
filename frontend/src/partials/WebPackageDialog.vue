<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-3 sm:p-6" @click.self="close" @keydown.esc.stop.prevent="close" @keydown.tab="trap">
    <section ref="panel" role="dialog" aria-modal="true" aria-labelledby="web-package-dialog-title" tabindex="-1" class="relative flex w-full max-w-2xl max-h-[90dvh] flex-col overflow-hidden rounded-2xl border border-slate-700 bg-slate-900 text-slate-100 shadow-2xl">
      <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-700 px-5 py-4 sm:px-7">
        <h3 id="web-package-dialog-title" class="text-xl font-bold">{{ title }}</h3>
        <button type="button" :disabled="busy" :aria-label="t('webPackages.close')" class="shrink-0 rounded-lg px-2 py-1 text-xl hover:bg-slate-800 disabled:opacity-40" @click="close">×</button>
      </div>
      <div class="overflow-y-auto overscroll-contain p-5 sm:p-7"><slot /></div>
    </section>
  </div>
</template>
<script setup>
import { ref, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useI18n } from 'vue-i18n'
const props = defineProps({ title: String, busy: Boolean })
const emit = defineEmits(['close'])
const { t } = useI18n()
const panel = ref(null)
const opener = document.activeElement
const previousOverflow = document.body.style.overflow
function close() { if (!props.busy) emit('close') }
function trap(event) {
  const nodes = [...panel.value.querySelectorAll('button:not(:disabled), a[href], input, select, textarea')].filter(el => el.getClientRects().length)
  if (!nodes.length) { event.preventDefault(); panel.value.focus(); return }
  const first = nodes[0], last = nodes[nodes.length - 1]
  if (event.shiftKey && (document.activeElement === first || document.activeElement === panel.value)) { event.preventDefault(); last.focus() }
  else if (!event.shiftKey && (document.activeElement === last || document.activeElement === panel.value)) { event.preventDefault(); first.focus() }
}
onMounted(async () => { document.body.style.overflow = 'hidden'; await nextTick(); (panel.value.querySelector('[data-initial-focus]') || panel.value).focus() })
onBeforeUnmount(() => { document.body.style.overflow = previousOverflow; opener?.focus({ preventScroll: true }) })
</script>
