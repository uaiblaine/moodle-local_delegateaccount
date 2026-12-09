# MAIN_S15_revocation: the revocation notice reads any stored value as a boolean (the earlier draft).
s{!manager::get_config_bool\(\x27notifyonrevocation\x27, true\)}{!(bool) get_config(\x27local_delegateaccount\x27, \x27notifyonrevocation\x27)};
