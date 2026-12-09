# A_S2b: require_action() no longer asks the session first.
s{(public static function require_action\(string \$action\): void \{\n)        self::require_real_session\(\);\n}{$1};
