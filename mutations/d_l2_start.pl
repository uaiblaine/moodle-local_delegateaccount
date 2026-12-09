# D_L2_start: a delegation revoked after the page's check still opens the account.
s{if \(\$delegationid <= 0\) \{\n\s*throw new \\moodle_exception\('error_unauthorised', 'local_delegateaccount'\);\n\s*\}\n}{};
