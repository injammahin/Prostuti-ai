/** The language of pages that are in one language whatever the menus are in: "en", "bn", or null for the rest of the website. */
export function pageLanguage(pathname = window.location.pathname) {
  if (/^\/study-abroad\/en(\/|$)/.test(pathname)) return "en"
  return /^\/study-abroad(\/|$)/.test(pathname) ? "bn" : null
}
