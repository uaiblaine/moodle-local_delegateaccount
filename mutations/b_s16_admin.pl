# B_S16_admin: a site administrator's account is eligible although protected.
s{if \(\$withprivileged && self::protect_privileged_targets\(\)\) \{}{if (false) \{};
