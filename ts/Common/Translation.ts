import { translate as t } from '@nextcloud/l10n'
import { Access, Permission } from './Api.ts'

export const AccessOptions: Record<Access, string> = {
	[Access.Public]: t('bbb', 'Public'),
	[Access.Password]: t('bbb', 'Internal + Password protection for guests'),
	[Access.WaitingRoom]: t('bbb', 'Internal + Waiting room for guests'),
	[Access.WaitingRoomAll]: t('bbb', 'Waiting room for all users'),
	[Access.Internal]: t('bbb', 'Internal'),
	[Access.InternalRestricted]: t('bbb', 'Internal restricted'),
}

export const PermissionsOptions: Record<Permission, string> = {
	[Permission.Admin]: t('bbb', 'admin'),
	[Permission.Moderator]: t('bbb', 'moderator'),
	[Permission.User]: t('bbb', 'user'),
}
