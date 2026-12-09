# E_L2_copy_source: a copy reads a source revoked while it waited.
s{if \(!in_array\(\$sourceid, \$open, true\)\) \{\n\s*return \[\[\], \[\]\];\n\s*\}\n}{};
