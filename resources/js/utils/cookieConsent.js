/**
 * Cookie Consent Utility Functions
 * 
 * This module handles cookie consent management, including:
 * - Storing user preferences
 * - Checking consent status
 * - Blocking/allowing cookies based on preferences
 * - Managing cookie categories (essential, analytics, marketing)
 */

// Cookie categories
export const COOKIE_CATEGORIES = {
  ESSENTIAL: 'essential',
  ANALYTICS: 'analytics',
  MARKETING: 'marketing',
}

// Cookie consent storage key
const CONSENT_COOKIE_NAME = 'cookie_consent'
const CONSENT_COOKIE_EXPIRY_DAYS = 365 // Store consent for 1 year

/**
 * Set a cookie
 * @param {string} name - Cookie name
 * @param {string} value - Cookie value
 * @param {number} days - Expiry days
 * @param {boolean} essential - Whether this is an essential cookie (always allowed)
 */
export function setCookie(name, value, days = 365, essential = false) {
  // Essential cookies are always set
  if (essential) {
    const expires = new Date()
    expires.setTime(expires.getTime() + days * 24 * 60 * 60 * 1000)
    document.cookie = `${name}=${value};expires=${expires.toUTCString()};path=/;SameSite=Lax`
    return
  }

  // Check consent before setting non-essential cookies
  const consent = getCookieConsent()
  if (!consent || !consent.accepted) {
    return false
  }

  // Check category-specific consent
  const category = getCookieCategory(name)
  if (category === COOKIE_CATEGORIES.ANALYTICS && !consent.analytics) {
    return false
  }
  if (category === COOKIE_CATEGORIES.MARKETING && !consent.marketing) {
    return false
  }

  // Set the cookie
  const expires = new Date()
  expires.setTime(expires.getTime() + days * 24 * 60 * 60 * 1000)
  document.cookie = `${name}=${value};expires=${expires.toUTCString()};path=/;SameSite=Lax`
  return true
}

/**
 * Get a cookie value
 * @param {string} name - Cookie name
 * @returns {string|null} - Cookie value or null
 */
export function getCookie(name) {
  const nameEQ = name + '='
  const ca = document.cookie.split(';')
  for (let i = 0; i < ca.length; i++) {
    let c = ca[i]
    while (c.charAt(0) === ' ') c = c.substring(1, c.length)
    if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length)
  }
  return null
}

/**
 * Delete a cookie
 * @param {string} name - Cookie name
 */
export function deleteCookie(name) {
  document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/;`
}

/**
 * Get cookie consent preferences
 * @returns {Object|null} - Consent object or null if not set
 */
export function getCookieConsent() {
  const consent = getCookie(CONSENT_COOKIE_NAME)
  if (!consent) return null
  
  try {
    return JSON.parse(decodeURIComponent(consent))
  } catch (e) {
    return null
  }
}

/**
 * Set cookie consent preferences
 * @param {Object} preferences - Consent preferences
 * @param {boolean} preferences.accepted - Whether user accepted cookies
 * @param {boolean} preferences.analytics - Whether analytics cookies are allowed
 * @param {boolean} preferences.marketing - Whether marketing cookies are allowed
 */
export function setCookieConsent(preferences) {
  const consent = {
    accepted: preferences.accepted || false,
    analytics: preferences.analytics || false,
    marketing: preferences.marketing || false,
    timestamp: new Date().toISOString(),
  }

  // Always allow essential cookies
  consent.essential = true

  // Store consent in cookie
  const expires = new Date()
  expires.setTime(expires.getTime() + CONSENT_COOKIE_EXPIRY_DAYS * 24 * 60 * 60 * 1000)
  const consentString = encodeURIComponent(JSON.stringify(consent))
  document.cookie = `${CONSENT_COOKIE_NAME}=${consentString};expires=${expires.toUTCString()};path=/;SameSite=Lax`

  // Trigger consent change event
  window.dispatchEvent(new CustomEvent('cookieConsentChanged', { detail: consent }))
}

/**
 * Check if user has given consent
 * @returns {boolean} - Whether consent has been given
 */
export function hasConsent() {
  const consent = getCookieConsent()
  return consent !== null && consent.accepted
}

/**
 * Check if analytics cookies are allowed
 * @returns {boolean} - Whether analytics cookies are allowed
 */
export function allowAnalytics() {
  const consent = getCookieConsent()
  return consent !== null && consent.accepted && consent.analytics === true
}

/**
 * Check if marketing cookies are allowed
 * @returns {boolean} - Whether marketing cookies are allowed
 */
export function allowMarketing() {
  const consent = getCookieConsent()
  return consent !== null && consent.accepted && consent.marketing === true
}

/**
 * Get cookie category based on name
 * @param {string} cookieName - Cookie name
 * @returns {string} - Cookie category
 */
function getCookieCategory(cookieName) {
  const name = cookieName.toLowerCase()
  
  // Essential cookies (always allowed)
  if (name.includes('session') || 
      name.includes('csrf') || 
      name.includes('xsrf') ||
      name.includes('laravel_session') ||
      name.includes('remember_web') ||
      name.includes('guest_cart') ||
      name.includes('cookie_consent')) {
    return COOKIE_CATEGORIES.ESSENTIAL
  }
  
  // Analytics cookies
  if (name.includes('_ga') || 
      name.includes('_gid') || 
      name.includes('_gat') ||
      name.includes('analytics') ||
      name.includes('gtag')) {
    return COOKIE_CATEGORIES.ANALYTICS
  }
  
  // Marketing cookies
  if (name.includes('_fbp') || 
      name.includes('_fbc') ||
      name.includes('facebook') ||
      name.includes('pixel') ||
      name.includes('marketing') ||
      name.includes('advertising')) {
    return COOKIE_CATEGORIES.MARKETING
  }
  
  // Default to essential for unknown cookies
  return COOKIE_CATEGORIES.ESSENTIAL
}

/**
 * Clear all non-essential cookies
 */
export function clearNonEssentialCookies() {
  const consent = getCookieConsent()
  if (!consent) return

  // Get all cookies
  const cookies = document.cookie.split(';')
  
  cookies.forEach(cookie => {
    const [name] = cookie.trim().split('=')
    if (!name) return
    
    const category = getCookieCategory(name)
    
    // Don't delete essential cookies or consent cookie
    if (category === COOKIE_CATEGORIES.ESSENTIAL || name === CONSENT_COOKIE_NAME) {
      return
    }
    
    // Delete analytics cookies if not allowed
    if (category === COOKIE_CATEGORIES.ANALYTICS && !consent.analytics) {
      deleteCookie(name)
    }
    
    // Delete marketing cookies if not allowed
    if (category === COOKIE_CATEGORIES.MARKETING && !consent.marketing) {
      deleteCookie(name)
    }
  })
}

/**
 * Initialize analytics scripts based on consent
 */
export function initializeAnalytics() {
  if (!allowAnalytics()) {
    // Remove analytics scripts if consent was revoked
    removeAnalyticsScripts()
    return
  }

  // Initialize Google Analytics if configured
  if (typeof window.gtag === 'function') {
    // Analytics already initialized
    return
  }

  // You can add Google Analytics initialization here
  // Example:
  // window.dataLayer = window.dataLayer || []
  // function gtag(){dataLayer.push(arguments)}
  // gtag('js', new Date())
  // gtag('config', 'GA_MEASUREMENT_ID')
}

/**
 * Initialize marketing scripts based on consent
 */
export function initializeMarketing() {
  if (!allowMarketing()) {
    // Remove marketing scripts if consent was revoked
    removeMarketingScripts()
    return
  }

  // Initialize Facebook Pixel if configured
  // You can add Facebook Pixel initialization here
  // Example:
  // const script = document.createElement('script')
  // script.innerHTML = `!function(f,b,e,v,n,t,s){...}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js')`
  // document.head.appendChild(script)
}

/**
 * Remove analytics scripts
 */
function removeAnalyticsScripts() {
  // Remove Google Analytics scripts
  const gtagScripts = document.querySelectorAll('script[src*="googletagmanager"], script[src*="google-analytics"]')
  gtagScripts.forEach(script => script.remove())
  
  // Clear analytics cookies
  const analyticsCookies = ['_ga', '_gid', '_gat', '_gat_gtag']
  analyticsCookies.forEach(name => {
    deleteCookie(name)
    // Also delete with domain variations
    const domain = window.location.hostname
    deleteCookie(`${name}_${domain.split('.').slice(-2).join('.')}`)
  })
}

/**
 * Remove marketing scripts
 */
function removeMarketingScripts() {
  // Remove Facebook Pixel scripts
  const fbScripts = document.querySelectorAll('script[src*="facebook.net"], script[src*="fbevents"]')
  fbScripts.forEach(script => script.remove())
  
  // Clear marketing cookies
  const marketingCookies = ['_fbp', '_fbc']
  marketingCookies.forEach(name => {
    deleteCookie(name)
  })
}

