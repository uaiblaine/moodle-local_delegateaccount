# I_past_widest: a second change keeps only the period before it.
s{\$record->paststart = \$paststart > 0 \? min\(\$paststart, \$timestart\) : \$timestart;}{\$record->paststart = \$timestart;};
