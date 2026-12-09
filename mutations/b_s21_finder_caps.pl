# B_S21_finder_caps: the user-list finder misses the person who changed an override.
s{\n\s*UNION\n\s*SELECT usermodified AS userid\n\s*FROM \{local_delegateaccount_caps\}\n\s*WHERE usermodified = :capsusermodified}{};
