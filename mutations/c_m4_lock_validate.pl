# C_M4_lock_validate: creation no longer re-checks the people under the locks.
s{\n\s*self::validate_users\(\$realuserids, \$delegateduserids\);\n(\s*// A current delegation that has expired)}{\n$1};
