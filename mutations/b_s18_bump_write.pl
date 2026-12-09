# B_S18_bump_write: the writers leave the revision as it was.
my $n = 0; s{self::new_revision\(\);}{++$n == 2 ? '' : $&}ge;
