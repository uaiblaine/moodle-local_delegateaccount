# B_S10_copy: copy() writes the source's Allow for anybody.
my $n = 0; s{self::require_allow_permitted\(\$changes\);}{++$n == 3 ? '' : $&}ge;
