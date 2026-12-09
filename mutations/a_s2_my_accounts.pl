# A_S2g: list the accounts that can be opened from inside a Log in as session.
s{if \(!permission::in_real_session\(\)\) \{\n            return \[\x27total\x27 => 0}{if (false) \{\n            return [\x27total\x27 => 0};
