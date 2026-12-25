export const gbsLinks = {
  register: 'https://gbsplatform.net/app/register',
  login: 'https://gbsplatform.net/app/login',
  pricing: 'https://gbsplatform.net/pricing',
  details: 'https://gbsplatform.net/#product',
}

export const products = [
  { id: 'agrobim', name: 'Agro BiM Digital', url: 'https://agrobim.digital/' },
  { id: 'gbs', name: 'GBS Platform', url: gbsLinks.details },
]

export function findProduct(id) {
  return products.find(product => product.id === id)
}
