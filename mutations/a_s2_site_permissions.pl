# A_S2e: the site overrides are read inside a Log in as session.
s{(self::validate_context\(\$context\);\n)            permission::require_real_session\(\);\n}{$1};
