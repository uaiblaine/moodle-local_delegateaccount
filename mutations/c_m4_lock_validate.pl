# C_M4_lock_validate: creation no longer re-checks the people under the locks.
s{\n\s*self::validate_users\(\$realuserids, \$delegateduserids\);\n(\s*\$candidates = self::get_new_pairs\()}{\n$1};
