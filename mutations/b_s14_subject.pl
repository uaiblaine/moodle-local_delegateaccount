# B_S14_subject: the names in a subject are HTML-escaped in a plain-text field.
s{self::replace_placeholders\(\$subject, \$values\)}{self::replace_placeholders(\$subject, array_map('s', \$values))};
