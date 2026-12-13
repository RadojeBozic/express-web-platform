import api from '@/api/http'

// Imported only behind import.meta.env.DEV; absent from production output.
export function testCheckout(amount) {
  if (!import.meta.env.DEV) throw new Error('Stripe testing is disabled')
  return api.post('/stripe/checkout', {
    amount, currency: 'eur', description: 'Local Stripe checkout test', token: 'tok_visa',
  })
}
