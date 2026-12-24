# I_days_calendar: the maximum is counted in blocks of 24 hours only.
s{return max\(\$timestart \+ \$days \* DAYSECS, \$calendar->getTimestamp\(\)\);}{return \$timestart + \$days * DAYSECS;};
