# A_S2f: the earlier draft of the options service: has() or the bare capability.
s{permission::require_action\(permission::CREATE\);}{if (!permission::has(permission::CREATE)) \{ require_capability(permission::get_capability(permission::CREATE), \$syscontext); \}};
