# A_S12a: create without the lock of the authorised users.
s{(\$createddelegations = \[\];\n        )\$locks = self::lock_authorised_users\(\$realuserids\);}{$1\$locks = [];};
