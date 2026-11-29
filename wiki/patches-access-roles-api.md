# Patches: access roles API

The /api/access routes: permission catalog, portable role definition (export) and apply. Code: Controller/Api/AccessRoleApiController.php, Service/Access/AccessRoleDefinition.php, Service/Access/AccessGuard.php.

## Rules

- Routes: `GET /api/access/permissions`, `GET /api/access/roles/definition?name=`, `GET /api/access/roles/definitions`, `POST /api/access/roles/apply`.
- Reading needs `user:roles:view`. Applying is admin only (a role editor could give their own role isAdmin).
- Apply is a dryRun unless the body says `dryRun: false`. Mode is `replace` by default (`merge` adds to what the role has and never removes isAdmin). `strict` (default false): an unknown permission key refuses the whole apply instead of being reported and skipped.
- Body: `definition` (one) or `definitions` (list), plus `mode`, `dryRun`, `strict`, `source`. `dryRun` and `strict` must be booleans.
- Formats: `mautic.access.role.v1` (one role), `mautic.access.roles.v1` (list).
- The guards (AccessGuard) also run in a dryRun, so the report already says what a real apply would refuse: the last active admin and the caller's own admin role cannot be removed.
- A real apply saves all roles and the audit entry (bundle `user`, object `access`, action `apply`) in ONE DB transaction: an error on role N rolls back the earlier roles.
- The guards live only in these routes (and the MCP tools that call the same services), not in Mautic's own role screens.
- Errors use the Mautic API shape `{"errors":[{"code","message"}]}`.
