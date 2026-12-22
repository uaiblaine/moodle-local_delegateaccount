# G_tables_upgrade: deleting an account while an upgrade runs leaves its delegations open.
s{return !during_initial_install\(\) && self::installed_version\(\) > 0;}{return !during_initial_install() && self::installed_version() > 0 && empty(\$GLOBALS['CFG']->upgraderunning);};
