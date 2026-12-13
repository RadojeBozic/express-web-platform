<template>
  <ul class="mt-3 space-y-2 text-sm break-words" data-service-order-lines>
    <li>{{ t('software.created') }}</li>
    <li v-for="item in invoice.items" :key="item.service_code">{{ item.name }} · {{ item.service_code }}<br>{{ item.qty }} {{ item.unit_label }} · {{ item.period_label }}<br>{{ money(item.unit_price_cents) }} × {{ item.qty }} = {{ money(item.line_total_minor) }}</li>
  </ul>
</template>
<script setup>
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
defineProps({ invoice: Object })
const money = value => new Intl.NumberFormat('sr-RS', { style: 'currency', currency: 'RSD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value / 100)
</script>
