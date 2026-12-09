# E_L2_lock: a write of session permissions takes no lock against a revocation.
s{return manager::with_people_locked\(\n\s*\$realuserids,\n\s*fn\(\) => (\$function\(self::existing_delegations\(\$delegationids\)\))\n\s*\);}{return $1;};
