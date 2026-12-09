# A_S12c: go on when the lock was not taken.
s{if \(!\$lock\) \{\n                self::release_locks\(\$locks\);\n                throw}{if (!\$lock) \{\n                continue;\n                throw};
