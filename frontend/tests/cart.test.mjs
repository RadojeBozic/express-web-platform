import test from 'node:test'
import assert from 'node:assert/strict'
import { build } from 'vite'
import { resolve, dirname } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const bundle = await build({
  configFile: false, root, logLevel: 'silent',
  resolve: { alias: { '@': resolve(root, 'src') } },
  plugins: [{ name: 'fake-local-http', load(id) {
    if (id.replaceAll('\\', '/').endsWith('/src/api/http.js')) return `export default { get: async () => { if (globalThis.__cartApiFailure) throw new Error('Synthetic API failure'); return { data: structuredClone(globalThis.__cartCatalog) } } }`
  } }],
  build: { write: false, minify: false, lib: { entry: resolve(root, 'src/utils/CartService.js'), formats: ['es'] } },
})
const code = (Array.isArray(bundle) ? bundle[0] : bundle).output.find(o => o.type === 'chunk').code
let moduleId = 0
const service = (id, amount, mode = 'base', period = 'month', unit = 'month') => ({ id, code: `svc-${id}`, amount_minor: amount, mode, period, unit, currency: 'RSD', max_quantity: 100, names: { sr: `Usluga ${id}`, en: `Service ${id}`, de: `Leistung ${id}` } })
const catalog = () => ({ version: 2, currency: 'RSD', revision: 'a'.repeat(64), max_total_minor: 1000000000, services: [service(19,119000),service(20,299000,'base','hour','hour'),service(8,4590000,'base','year','year'),service(7,4590000,'quote','once','project'),service(21,null,'quote','quote','quote')] })
async function setup(payload) {
  const storage = new Map(payload === undefined ? [] : [['express_cart', JSON.stringify(payload)]])
  globalThis.localStorage = { getItem: key => storage.get(key) ?? null, setItem: (key,value) => storage.set(key,String(value)) }
  globalThis.window = new EventTarget()
  globalThis.__cartCatalog = catalog()
  globalThis.__cartApiFailure = false
  const module = await import('data:text/javascript;base64,' + Buffer.from(code + `\n// case ${moduleId++}`).toString('base64'))
  return { cart: module.useCart(), storage, flush: () => new Promise(resolve => setImmediate(resolve)) }
}

test('v1 EUR migration preserves source, excludes quotes, blocks unknown and requires reviewed RSD prices', async () => {
  const payload = { version:1, items:[{id:'svc-20',name:'Old maintenance',price:2500,quantity:2,variantKey:'sr'},{id:'svc-19',name:'Old support',price:1000,quantity:1},{id:'svc-7',name:'Old custom project',price:39000,quantity:1},{id:'unknown',name:'Keep this content',price:1234,quantity:1}] }
  const {cart,storage,flush} = await setup(payload)
  await cart.refreshCatalog()
  assert.equal(cart.totalPrice.value,717000)
  assert.equal(cart.cart.value.length,4)
  assert.equal(cart.cart.value[0].previous.price,2500)
  assert.equal(cart.cart.value[0].previous.currency,'EUR')
  assert.equal(cart.reviewRequired.value,true)
  cart.acknowledgePrices();assert.equal(cart.canSubmit.value,false)
  cart.removeFromCart('unknown');assert.equal(cart.canSubmit.value,true)
  assert.deepEqual(cart.orderPayload(),{catalog_revision:'a'.repeat(64),items:[{service_code:'svc-20',qty:2},{service_code:'svc-19',qty:1}]})
  cart.clearPurchased();assert.equal(cart.cart.value.length,1);assert.equal(cart.cart.value[0].service_code,'svc-7')
  await flush();assert.deepEqual(JSON.parse(storage.get('express_cart_v1_backup')),payload)
})

test('recognized service codes merge language variants without multiplying the annual Blog price', async () => {
  const {cart,flush} = await setup({version:1,items:[{id:'svc-8',variantKey:'sr',name:'Blog',quantity:1,price:39000},{id:'svc-8',variantKey:'de',name:'Blog DE',quantity:1,price:39000}]})
  await cart.refreshCatalog();assert.equal(cart.cart.value.length,1);assert.equal(cart.cart.value[0].quantity,2)
  assert.equal(cart.cart.value[0].legacy_sources.length,2)
  assert.equal(cart.totalPrice.value,9180000)
  assert.equal(cart.cart.value[0].period,'year')
  cart.addToCart({service_code:'svc-8',quantity:1,variantKey:'en',price:1});assert.equal(cart.cart.value.length,1);assert.equal(cart.cart.value[0].quantity,3)
  assert.equal(cart.addToCart({service_code:'svc-7',quantity:1}),false)
  await flush()
})

test('stored v2 prices cannot survive a catalog change without review; API failure disables submission', async () => {
  const {cart,flush} = await setup({version:2,revision:'b'.repeat(64),reviewed:true,items:[{id:'svc-19',service_code:'svc-19',quantity:1,price:1,currency:'RSD',period:'month'}]})
  await cart.refreshCatalog();assert.equal(cart.cart.value[0].price,119000);assert.equal(cart.reviewRequired.value,true)
  cart.acknowledgePrices();assert.equal(cart.canSubmit.value,true)
  globalThis.__cartCatalog.services[0].amount_minor=129000;globalThis.__cartCatalog.revision='c'.repeat(64)
  await cart.refreshCatalog(true);assert.equal(cart.totalPrice.value,129000);assert.equal(cart.canSubmit.value,false)
  cart.acknowledgePrices();globalThis.__cartApiFailure=true;await cart.refreshCatalog(true)
  assert.equal(cart.catalogError.value,true);assert.equal(cart.canSubmit.value,false);assert.equal(cart.totalPrice.value,129000)
  await flush()
})

test('invalid and unknown legacy rows are retained; quantity and amount limits block billing', async () => {
  const {cart,flush} = await setup({version:1,items:[{id:'svc-19',quantity:null,price:1000},{name:'No code A',quantity:1},{name:'No code B',quantity:1}]})
  await cart.refreshCatalog();assert.equal(cart.cart.value.length,3);assert.equal(cart.cart.value[0].status,'invalid');assert.equal(cart.cart.value[1].status,'unknown');assert.equal(cart.cart.value[2].status,'unknown')
  cart.updateQuantity('svc-19','',1);assert.equal(cart.cart.value[0].status,'ready')
  cart.updateQuantity('svc-19','',101);assert.equal(cart.cart.value[0].quantity,1)
  cart.removeFromCart('unknown-1');cart.removeFromCart('unknown-2');cart.acknowledgePrices();assert.equal(cart.canSubmit.value,true)
  globalThis.__cartCatalog.max_total_minor=100;globalThis.__cartCatalog.revision='d'.repeat(64);await cart.refreshCatalog(true);cart.acknowledgePrices();assert.equal(cart.canSubmit.value,false)
  await flush()
})

test('new carts send only service codes, quantities and revision; review survives reload', async () => {
  const {cart,storage,flush} = await setup()
  await cart.refreshCatalog();cart.addToCart({service_code:'svc-20',quantity:2,price:1,currency:'EUR'});cart.addToCart({service_code:'svc-19',quantity:1})
  assert.equal(cart.totalPrice.value,717000);cart.acknowledgePrices();await flush()
  const saved=JSON.parse(storage.get('express_cart'));assert.equal(saved.version,2)
  const next=await setup(saved);await next.cart.refreshCatalog();assert.equal(next.cart.canSubmit.value,true);assert.equal(next.cart.totalPrice.value,717000)
  assert.deepEqual(next.cart.orderPayload().items,[{service_code:'svc-20',qty:2},{service_code:'svc-19',qty:1}]);await next.flush()
})

test('duplicate unknown legacy ids retain both contents and can be removed individually', async () => {
  const {cart,flush} = await setup({version:1,items:[{id:'unknown',name:'First saved content',quantity:1},{id:'unknown',name:'Second saved content',quantity:1}]})
  await cart.refreshCatalog();assert.equal(cart.cart.value.length,2);assert.notEqual(cart.cart.value[0].id,cart.cart.value[1].id)
  cart.removeFromCart(cart.cart.value[0].id);assert.equal(cart.cart.value.length,1);assert.equal(cart.cart.value[0].name,'Second saved content');await flush()
})
