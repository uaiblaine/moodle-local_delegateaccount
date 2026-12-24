# I_past_page: the page of the report offers only the days of the current period.
s{\[\$timestart, \$accessend\] = manager::get_activity_period\(\$delegation\);}{[\$timestart, \$accessend] = [(int)\$delegation->timestart, manager::get_delegation_access_end(\$delegation)];};
