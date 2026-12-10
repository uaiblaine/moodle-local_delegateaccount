# F6: a page whose offset overflows an integer is accepted.
s{if \(\$page > intdiv\(PHP_INT_MAX, \$perpage\)\)}{if (false)};
