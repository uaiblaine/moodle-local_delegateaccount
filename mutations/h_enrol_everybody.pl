# H_enrol_everybody: the rule reads any user as the real person, so the account enrols nobody.
s{return self::is_delegated_session\(\) && \$userid === \(int\)\\core\\session\\manager::get_realuser\(\)->id;}{return self::is_delegated_session();};
