# A_S1b: accept a negative end (the finding), keeping the other checks.
s{if \(\$timestart <= 0 \|\| \$timeend < 0 \|\| }{if (\$timestart <= 0 || };
