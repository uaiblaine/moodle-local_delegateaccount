# G_tables_hook, G_tables_observer: the tables are read on a site where the plugin is not installed.
s{if \(!environment::has_tables\(\)\) \{}{if (false) \{};
