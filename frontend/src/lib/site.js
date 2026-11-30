import { CONTACT_ADDRESS, FACEBOOK_PAGE } from "@/content/contact"

// Public contact and social links, set in the frontend's .env or defaulted from content/contact.js.
export const CONTACT_EMAIL = import.meta.env.VITE_CONTACT_EMAIL || CONTACT_ADDRESS
export const FACEBOOK_URL = import.meta.env.VITE_FACEBOOK_URL || FACEBOOK_PAGE
