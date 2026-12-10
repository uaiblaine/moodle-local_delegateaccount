# B_S10_realuser: the Allow rule asks about the session's account instead of the real person.
s{if \(\$allowed && !is_siteadmin\(\(int\)\\core\\session\\manager::get_realuser\(\)->id\)\)}{if (\$allowed && !is_siteadmin())};
