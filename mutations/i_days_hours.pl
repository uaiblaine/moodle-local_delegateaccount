# I_days_hours: the maximum is counted in calendar days only, an hour shorter in spring.
s{return max\(\$timestart \+ \$days \* DAYSECS, \$calendar->getTimestamp\(\)\);}{return \$calendar->getTimestamp();};
