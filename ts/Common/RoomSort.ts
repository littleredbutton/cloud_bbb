import type { Room } from './Api.ts'

import { Permission } from './Api.ts'

/**
 * Compare rooms with favorites first, then by last usage (most recent first,
 * never used last), then by permission level (admin, moderator, user), then
 * by name.
 *
 * @param a - First room
 * @param b - Second room
 */
export function compareByFavorite(a: Room, b: Room): number {
	return (Number(b.favorite) - Number(a.favorite))
		|| ((b.lastUsed ?? 0) - (a.lastUsed ?? 0))
		|| ((a.permission ?? Permission.Admin) - (b.permission ?? Permission.Admin))
		|| a.name.localeCompare(b.name)
}
