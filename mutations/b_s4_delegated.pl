# B_S4_delegated: a check that throws outside a delegated session logs the person out.
s{empty\(\$USER->local_delegateaccount_delegated\)}{false};
s{\|\| !\\core\\session\\manager::is_loggedinas\(\)}{|| false};
