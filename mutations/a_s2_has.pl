# A_S2a: let has() answer for the session user inside Log in as.
s{if \(\(\$userid === null \|\| \$userid === \(int\)\$USER->id\) && !self::in_real_session\(\)\) \{}{if (false) \{};
