const thousands = new Intl.NumberFormat('pl-PL')

// 123456 grosze → "1234,56 zł", with integers only: no float, so nothing gets rounded.
export function formatMoney(grosze: number): string {
  const zloty = Math.floor(grosze / 100)
  const rest = String(grosze % 100).padStart(2, '0')

  return `${thousands.format(zloty)},${rest} zł`
}
