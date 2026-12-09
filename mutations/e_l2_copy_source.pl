# E_L2_copy_source: a copy reads a source revoked while it waited.
s{if \(!self::existing_delegations\(\[\$sourceid\]\)\) \{\n\s*return \[\[\], \[\]\];\n\s*\}\n}{};
