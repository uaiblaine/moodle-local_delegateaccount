# C_H1_settings: the plugin's settings are added to the tree inside a Log in as session.
s{if \(\$hassiteconfig && \\local_delegateaccount\\permission::in_real_session\(\)\) \{}{if (\$hassiteconfig) \{};
