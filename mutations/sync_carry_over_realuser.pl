# SYNC_carry_over_realuser: a renewal carries Allow when the session's account, not the real person, is an administrator.
s{(public static function carry_over\(.*?)if \(!is_siteadmin\(\(int\)\\core\\session\\manager::get_realuser\(\)->id\)\)}{$1if (!is_siteadmin())}s;
