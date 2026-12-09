# B_S9_site_prohibit: a delegation's override replaces a site Prohibit.
s{\$permissions = \$prohibited \+ self::get_overrides}{\$permissions = self::get_overrides};
