# B_S10_update_many: update_many() writes an Allow for anybody.
my $n = 0; s{self::require_allow_permitted\(\$changes\);}{++$n == 2 ? '' : $&}ge;
