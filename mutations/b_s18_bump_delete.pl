# B_S18_bump_delete: forget() leaves the revision as it was.
my $n = 0; s{self::new_revision\(\);}{++$n == 1 ? '' : $&}ge;
