# B_S10_update: update() (and replace(), which calls it) writes an Allow for anybody.
my $n = 0; s{self::require_allow_permitted\(\$changes\);}{++$n == 1 ? '' : $&}ge;
