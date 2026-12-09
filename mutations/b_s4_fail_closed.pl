# B_S4_fail_closed: a check that throws inside a delegated session lets the request go on.
s{require_logout\(\);\n}{};
s{return self::ENDED;}{return self::SKIPPED;};
