export const products = [
  { id: 'agrobim', name: 'Agro BiM Digital', url: 'https://agrobim.digital/' },
  { id: 'gbs', name: 'GBS Platform', url: 'https://gbsplatform.net/' },
]

export function findProduct(id) {
  return products.find(product => product.id === id)
}
