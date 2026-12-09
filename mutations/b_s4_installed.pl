# B_S4_installed: a check that throws before the plugin is installed ends the session all the same.
s{get_config\('local_delegateaccount', 'version'\) === false}{false};
