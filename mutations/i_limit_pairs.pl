# I_limit_pairs: a pair that already exists takes a place in the limit of the form.
s{(function get_new_pairs\(.*?)if \(\$realid === \$delid \|\| isset\(\$existingmap\[\$realid \. ':' \. \$delid\]\)\) \{}{$1if (\$realid === \$delid) \{}s;
