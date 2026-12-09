# E_L1_sort: sorting by name reads a deleted person's stored name.
s{"CASE WHEN \$alias\.deleted = 0 THEN 0 ELSE 1 END, " \.\n\s*}{};
s{CASE WHEN \$alias\.deleted = 0 THEN \$alias\.lastname ELSE '' END}{\$alias.lastname};
s{CASE WHEN \$alias\.deleted = 0 THEN \$alias\.firstname ELSE '' END}{\$alias.firstname};
