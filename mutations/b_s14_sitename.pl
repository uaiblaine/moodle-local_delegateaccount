# B_S14_sitename: the site name is escaped before each sink escapes it again.
s{format_string\(\$SITE->fullname, true, \['context' => \\context_system::instance\(\), 'escape' => false\]\)}{format_string(\$SITE->fullname, true)};
