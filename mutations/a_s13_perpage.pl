# A_S13b: accept a page size of zero, which the queries read as no limit.
s{if \(\$page < 0 \|\| \$perpage < 1 \|\| \$perpage > self::MAX_PAGE_SIZE\)}{if (\$page < 0 || \$perpage < 0 || \$perpage > self::MAX_PAGE_SIZE)};
