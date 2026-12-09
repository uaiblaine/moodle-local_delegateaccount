# C_M1_chunks: only the first part of a long list of changes is logged.
s{array_chunk\(\$changes, self::EVENT_CHANGES, true\)}{[array_slice(\$changes, 0, self::EVENT_CHANGES, true)]};
