/**
 * Preset TTL Stale-While-Revalidate (SWR) untuk Inertia v2 `<Link cacheFor={...}>`.
 * Format `[stale, expire]`: selama masa `stale`, cache langsung dipakai (0 ms) tanpa request;
 * antara `stale` dan `expire`, cache langsung ditampilkan sambil revalidate di background.
 */
export const CATALOG_SWR = ['30s', '2m'];
export const USER_SWR = ['15s', '1m'];
export const BACKOFFICE_SWR = ['15s', '45s'];
