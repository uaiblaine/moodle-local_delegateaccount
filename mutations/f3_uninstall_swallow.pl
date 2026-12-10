# F3: the uninstallation swallows a failure to end the sessions and goes on.
s{    \\local_delegateaccount\\manager::end_all_sessions\(\);}{    try { \\local_delegateaccount\\manager::end_all_sessions(); } catch (\\Throwable \$e) { return true; }};
