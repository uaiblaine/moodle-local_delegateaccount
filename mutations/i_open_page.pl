# I_open_page: the page of a renewed delegation offers actions that fail.
s{\$open = manager::is_open\(\$delegation\);}{\$open = \$status !== manager::STATUS_REVOKED;};
