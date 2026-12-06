/**
 * Optimize image URLs for list/card rendering.
 * For Cloudinary URLs, injects automatic format, quality, and width limit
 * so the browser downloads & decodes appropriately sized thumbnails instead of multi-MB originals.
 */
export function optimizeImageUrl(url?: string | null, width = 400): string {
  if (!url) return ''

  const uploadMarker = '/image/upload/'
  if (url.includes('res.cloudinary.com') && url.includes(uploadMarker)) {
    const [, rest] = url.split(uploadMarker)
    // Avoid duplicating transformations if already present
    if (rest && !rest.startsWith('f_auto') && !rest.startsWith('w_')) {
      return url.replace(uploadMarker, `${uploadMarker}f_auto,q_auto,w_${width},c_limit/`)
    }
  }

  return url
}
