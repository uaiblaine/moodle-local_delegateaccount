# A_S16a: list the accounts by the old filter, admins and the guest included.
s{                   AND \$eligiblesql\n}{                   AND u.deleted = 0 AND u.suspended = 0\n};
