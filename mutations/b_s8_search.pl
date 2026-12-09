# B_S8_search: every identity column is searched, whatever the viewer may see.
s{array_merge\(\['fullname'\], identity::search_fields\(\\context_system::instance\(\)\)\)}{['fullname', 'username', 'email', 'idnumber']};
