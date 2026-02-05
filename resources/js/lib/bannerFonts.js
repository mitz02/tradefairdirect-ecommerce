/**
 * Banner customizer font list and Google Fonts loading helper.
 * Used by BannerCustomizer and by HomePage2 to load fonts for hero customizer slides.
 */

export const FONTS = [
  { name: 'Default (System)', value: 'inherit' },
  // Sans-serif
  { name: 'Inter', value: "'Inter', sans-serif", google: 'Inter:wght@400;500;600;700;800' },
  { name: 'Poppins', value: "'Poppins', sans-serif", google: 'Poppins:wght@400;500;600;700;800' },
  { name: 'Plus Jakarta Sans', value: "'Plus Jakarta Sans', sans-serif", google: 'Plus+Jakarta+Sans:wght@400;500;600;700;800' },
  { name: 'Figtree', value: "'Figtree', sans-serif", google: 'Figtree:wght@400;500;600;700;800' },
  { name: 'Roboto', value: "'Roboto', sans-serif", google: 'Roboto:wght@400;500;700;900' },
  { name: 'Open Sans', value: "'Open Sans', sans-serif", google: 'Open+Sans:wght@400;600;700' },
  { name: 'Lato', value: "'Lato', sans-serif", google: 'Lato:wght@400;700;900' },
  { name: 'Montserrat', value: "'Montserrat', sans-serif", google: 'Montserrat:wght@400;500;600;700;800' },
  { name: 'Raleway', value: "'Raleway', sans-serif", google: 'Raleway:wght@400;500;600;700;800' },
  { name: 'Nunito', value: "'Nunito', sans-serif", google: 'Nunito:wght@400;600;700;800' },
  { name: 'Work Sans', value: "'Work Sans', sans-serif", google: 'Work+Sans:wght@400;500;600;700' },
  { name: 'DM Sans', value: "'DM Sans', sans-serif", google: 'DM+Sans:wght@400;500;600;700' },
  { name: 'Space Grotesk', value: "'Space Grotesk', sans-serif", google: 'Space+Grotesk:wght@400;500;600;700' },
  { name: 'Source Sans 3', value: "'Source Sans 3', sans-serif", google: 'Source+Sans+3:wght@400;500;600;700;800' },
  { name: 'Lexend', value: "'Lexend', sans-serif", google: 'Lexend:wght@400;500;600;700;800' },
  { name: 'Outfit', value: "'Outfit', sans-serif", google: 'Outfit:wght@400;500;600;700;800' },
  { name: 'Manrope', value: "'Manrope', sans-serif", google: 'Manrope:wght@400;500;600;700;800' },
  { name: 'Sora', value: "'Sora', sans-serif", google: 'Sora:wght@400;500;600;700;800' },
  { name: 'Rubik', value: "'Rubik', sans-serif", google: 'Rubik:wght@400;500;600;700;800' },
  { name: 'Ubuntu', value: "'Ubuntu', sans-serif", google: 'Ubuntu:wght@400;500;700' },
  { name: 'Fira Sans', value: "'Fira Sans', sans-serif", google: 'Fira+Sans:wght@400;500;600;700;800' },
  { name: 'Karla', value: "'Karla', sans-serif", google: 'Karla:wght@400;500;600;700;800' },
  { name: 'Cabin', value: "'Cabin', sans-serif", google: 'Cabin:wght@400;500;600;700' },
  { name: 'Barlow', value: "'Barlow', sans-serif", google: 'Barlow:wght@400;500;600;700;800' },
  { name: 'Quicksand', value: "'Quicksand', sans-serif", google: 'Quicksand:wght@400;500;600;700' },
  { name: 'Josefin Sans', value: "'Josefin Sans', sans-serif", google: 'Josefin+Sans:wght@400;500;600;700' },
  { name: 'PT Sans', value: "'PT Sans', sans-serif", google: 'PT+Sans:wght@400;700' },
  { name: 'Noto Sans', value: "'Noto Sans', sans-serif", google: 'Noto+Sans:wght@400;500;600;700;800' },
  { name: 'Archivo', value: "'Archivo', sans-serif", google: 'Archivo:wght@400;500;600;700;800' },
  { name: 'Red Hat Display', value: "'Red Hat Display', sans-serif", google: 'Red+Hat+Display:wght@400;500;600;700;800' },
  { name: 'Syne', value: "'Syne', sans-serif", google: 'Syne:wght@400;500;600;700;800' },
  { name: 'Commissioner', value: "'Commissioner', sans-serif", google: 'Commissioner:wght@400;500;600;700' },
  { name: 'Epilogue', value: "'Epilogue', sans-serif", google: 'Epilogue:wght@400;500;600;700;800' },
  { name: 'Mukta', value: "'Mukta', sans-serif", google: 'Mukta:wght@400;500;600;700;800' },
  { name: 'Hind', value: "'Hind', sans-serif", google: 'Hind:wght@400;500;600;700' },
  { name: 'Tajawal', value: "'Tajawal', sans-serif", google: 'Tajawal:wght@400;500;700;800' },
  // Display
  { name: 'Oswald', value: "'Oswald', sans-serif", google: 'Oswald:wght@400;500;600;700' },
  { name: 'Bebas Neue', value: "'Bebas Neue', sans-serif", google: 'Bebas+Neue' },
  { name: 'Anton', value: "'Anton', sans-serif", google: 'Anton' },
  // Serif
  { name: 'Playfair Display', value: "'Playfair Display', serif", google: 'Playfair+Display:wght@400;600;700' },
  { name: 'Merriweather', value: "'Merriweather', serif", google: 'Merriweather:wght@400;700' },
  { name: 'Lora', value: "'Lora', serif", google: 'Lora:wght@400;500;600;700' },
  { name: 'Libre Baskerville', value: "'Libre Baskerville', serif", google: 'Libre+Baskerville:wght@400;700' },
  { name: 'Cormorant Garamond', value: "'Cormorant Garamond', serif", google: 'Cormorant+Garamond:wght@400;500;600;700' },
  { name: 'PT Serif', value: "'PT Serif', serif", google: 'PT+Serif:wght@400;700' },
  { name: 'Source Serif 4', value: "'Source Serif 4', serif", google: 'Source+Serif+4:wght@400;500;600;700' },
  { name: 'Fraunces', value: "'Fraunces', serif", google: 'Fraunces:wght@400;500;600;700;800' },
  { name: 'Literata', value: "'Literata', serif", google: 'Literata:wght@400;500;600;700' },
  // Script / Cursive
  { name: 'Satisfy', value: "'Satisfy', cursive", google: 'Satisfy' },
  { name: 'Lobster', value: "'Lobster', cursive", google: 'Lobster' },
  { name: 'Great Vibes', value: "'Great Vibes', cursive", google: 'Great+Vibes' },
  // System / no Google
  { name: 'Georgia', value: "'Georgia', serif" },
  { name: 'Courier New', value: "'Courier New', monospace" },
  { name: 'Arial', value: "'Arial', sans-serif" },
  { name: 'Times New Roman', value: "'Times New Roman', serif" },
]

const valueToGoogle = Object.fromEntries(
  FONTS.filter((f) => f.google).map((f) => [f.value, f.google])
)

/**
 * Collect unique font-family values from customizer config (textElements + buttons).
 * @param {Object} config - { textElements: [], buttons: [] }
 * @returns {string[]}
 */
export function collectFontValuesFromConfig(config) {
  if (!config) return []
  const values = new Set()
  const push = (v) => v && v !== 'inherit' && values.add(v)
  ;(config.textElements || []).forEach((el) => push(el.fontFamily))
  ;(config.buttons || []).forEach((b) => push(b.fontFamily))
  return [...values]
}

/**
 * Build Google Fonts css2 URL for the given font-family values (e.g. "'Lobster', cursive").
 * Only includes fonts that are in FONTS and have a .google spec.
 * @param {string[]} fontValues
 * @returns {string|null} URL or null if none to load
 */
export function getGoogleFontsUrlForFontValues(fontValues) {
  if (!fontValues || fontValues.length === 0) return null
  const families = [...new Set(fontValues.map((v) => valueToGoogle[v]).filter(Boolean))]
  if (families.length === 0) return null
  return 'https://fonts.googleapis.com/css2?' + families.map((f) => `family=${f}`).join('&') + '&display=swap'
}
