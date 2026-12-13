import { ref, watch, computed } from 'vue'
import { loadServiceCatalog, serviceCatalog } from './ServiceCatalog'

const STORAGE_KEY = 'express_cart'
const CART_VERSION = 2
const read = value => { try { return JSON.parse(value) } catch { return null } }
function restore(payload) {
  const items = Array.isArray(payload?.items) ? payload.items : []
  return { version: 2, revision: payload?.version === 2 ? payload.revision : null,
    reviewed: payload?.version === 2 && payload.reviewed === true,
    items: items.map(item => ({ ...item, legacy: payload?.version !== 2 || item.legacy === true })) }
}
let initial
try {
  const raw = localStorage.getItem(STORAGE_KEY)
  initial = read(raw)
  if (raw && initial?.version !== 2 && !localStorage.getItem('express_cart_v1_backup')) localStorage.setItem('express_cart_v1_backup', raw)
} catch {}
const state = ref(restore(initial))
const catalogReady = ref(false), catalogError = ref(false)
const cart = computed(() => state.value.items)
const billableItems = computed(() => cart.value.filter(i => i.status === 'ready'))
const excludedItems = computed(() => cart.value.filter(i => i.status !== 'ready'))
const reviewRequired = computed(() => !state.value.reviewed && billableItems.value.length > 0)
const totalItems = computed(() => cart.value.reduce((n, i) => n + (Number.isSafeInteger(i.quantity) ? i.quantity : 0), 0))
const totalPrice = computed(() => billableItems.value.reduce((n, i) => n + i.price * i.quantity, 0))
const canSubmit = computed(() => !cart.value.some(i => ['unknown', 'invalid'].includes(i.status)) && catalogReady.value && !catalogError.value && !reviewRequired.value && billableItems.value.length > 0 && totalPrice.value <= serviceCatalog.value?.max_total_minor)
function persist() {
  try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state.value)) } catch {}
  window.dispatchEvent(new CustomEvent('cart-updated', { detail: { items: getCart(), totalItems: totalItems.value, totalPrice: totalPrice.value } }))
}
function canonicalize(catalog) {
  const merged = new Map()
  let changed = false
  for (const [index, original] of cart.value.entries()) {
    const code = original.service_code || original.id || `unknown-${index}`
    const service = catalog.services.find(s => s.code === code)
    const quantity = Number(Object.prototype.hasOwnProperty.call(original, 'quantity') ? original.quantity : (original.qty ?? 1))
    let status = !service ? 'unknown' : service.mode === 'quote' ? 'quote' : (!Number.isSafeInteger(quantity) || quantity < 1 || quantity > service.max_quantity) ? 'invalid' : 'ready'
    const previous = original.previous || (original.legacy ? { name: original.name, price: original.price, currency: 'EUR', period: 'legacy', quantity } : null)
    if (original.legacy || (service && (original.price !== service.amount_minor || original.period !== service.period || original.currency !== 'RSD'))) changed = true
    const item = { ...original, legacy_sources: original.legacy_sources || (original.legacy ? [{ ...original }] : []), id: code, service_code: code, quantity, status, previous, legacy: false,
      names: service?.names, name: service?.names?.sr || original.name || code, currency: service ? 'RSD' : original.currency,
      price: service?.amount_minor ?? null, unit: service?.unit, period: service?.period, max_quantity: service?.max_quantity }
    if (merged.has(code) && service) {
      const existing = merged.get(code); existing.quantity += quantity; existing.legacy_sources = [...(existing.legacy_sources || []), ...(item.legacy_sources || [])]
      if (existing.quantity > service.max_quantity) existing.status = 'invalid'
      changed = true
    } else {
      let key = service ? code : (original.id || code)
      while (merged.has(key)) key += '#' + index
      if (!service) item.id = key
      merged.set(key, item)
    }
  }
  state.value.items = [...merged.values()]
  if (changed || (state.value.revision && state.value.revision !== catalog.revision)) state.value.reviewed = false
  state.value.revision = catalog.revision
  catalogReady.value = true
}
async function refreshCatalog(force = false) {
  catalogError.value = false; catalogReady.value = false
  try { canonicalize(await loadServiceCatalog(force)) } catch { catalogError.value = true; catalogReady.value = false }
}
function acknowledgePrices() { if (catalogReady.value && !catalogError.value) state.value.reviewed = true }
function addToCart(raw) {
  const service = serviceCatalog.value?.services.find(s => s.code === (raw.service_code || raw.id))
  if (!service || service.mode !== 'base') return false
  const quantity = raw.quantity ?? 1
  if (!Number.isSafeInteger(quantity) || quantity < 1 || quantity > service.max_quantity) return false
  const existing = cart.value.find(i => i.service_code === service.code)
  if (existing) existing.quantity += quantity
  else state.value.items.push({ id: service.code, service_code: service.code, quantity, price: service.amount_minor, currency: 'RSD', period: service.period })
  canonicalize(serviceCatalog.value)
  return true
}
function updateQuantity(id, variantKey = '', qty = 1) {
  const item = cart.value.find(i => i.service_code === id || i.id === id)
  if (!item || !Number.isSafeInteger(qty) || qty < 0 || qty > (item.max_quantity || 100)) return
  if (qty === 0) removeFromCart(id)
  else { item.quantity = qty; if (serviceCatalog.value) canonicalize(serviceCatalog.value) }
}
function removeFromCart(id) { state.value.items = cart.value.filter(i => i.id !== id && (i.status === 'unknown' || i.service_code !== id)) }
function clearCart() { state.value.items = [] }
function clearPurchased() { state.value.items = excludedItems.value }
function replaceCart(items = []) { state.value = restore({ version: 1, items }); if (serviceCatalog.value) canonicalize(serviceCatalog.value) }
function getCart() { return cart.value.map(i => ({ ...i })) }
function orderPayload() { return { catalog_revision: state.value.revision, items: billableItems.value.map(i => ({ service_code: i.service_code, qty: i.quantity })) } }
watch(state, persist, { deep: true })
if (typeof window !== 'undefined') window.addEventListener('storage', e => {
  if (e.key === STORAGE_KEY) { state.value = restore(read(e.newValue)); catalogReady.value = false; refreshCatalog(true) }
})
export function useCart() { return { cart, billableItems, excludedItems, reviewRequired, catalogReady, catalogError, canSubmit,
  addToCart, updateQuantity, removeFromCart, clearCart, clearPurchased, replaceCart, getCart, totalItems, totalPrice, refreshCatalog, acknowledgePrices, orderPayload } }
export { cart, addToCart, updateQuantity, removeFromCart, clearCart, replaceCart, getCart, totalItems, totalPrice }
export function onCartUpdated(handler) { window.addEventListener('cart-updated', handler); handler({ detail: { items: getCart(), totalItems: totalItems.value, totalPrice: totalPrice.value } }) }
export function offCartUpdated(handler) { window.removeEventListener('cart-updated', handler) }
