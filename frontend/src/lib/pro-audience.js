/**
 * Pages whose visitors are not preparing for BCS or other government jobs: university admission, study abroad and
 * admission blog posts. Pro (the 52nd BCS course) means nothing to them, so the Pro popup stays away there.
 */
const NOT_FOR_PRO = [/^\/admission(\/|$)/, /^\/uni(\/|$)/, /^\/study-abroad(\/|$)/, /^\/blog\/[^/]*(admission|varsity|university|hsc|gst|ssc)/i]

export const proOfferFits = (pathname) => !NOT_FOR_PRO.some((rule) => rule.test(pathname))
