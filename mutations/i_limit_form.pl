# I_limit_form: the form does not check the limit, so the refusal comes after it was sent.
s{if \(\$limiterror = manager::get_creation_limit_error\(\$realuserids, \$delegateduserids\)\) \{}{if (\$limiterror = null) \{};
