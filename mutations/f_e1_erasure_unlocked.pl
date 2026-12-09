# F_E1_erasure_unlocked: the erasure ignores an authorised user that appeared after its locks were taken.
s{if \(\$unlocked && \$attempt < self::ATTEMPTS\) \{\n\s*return null;\n\s*\}\n}{};
