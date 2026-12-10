import { siteApi } from "@/lib/api"

// Load the public site settings once per page load and share them (announcement bar, review popup …).
let settingsPromise = null
export const loadSettings = () => (settingsPromise ||= siteApi.settings().catch(() => null))
