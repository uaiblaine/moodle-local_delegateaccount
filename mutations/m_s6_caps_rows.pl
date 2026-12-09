# MAIN_S6_caps_rows: keep the session permissions of the deleted person's delegations.
s{            \$DB->delete_records_list\(\x27local_delegateaccount_caps\x27, \x27delegationid\x27, \$chunk\);\n}{};
