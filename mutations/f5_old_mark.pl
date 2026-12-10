# F5: a session that carries only the old mark in $SESSION is not ended.
s{if \(!empty\(\$SESSION->local_delegateaccount_delegated\)\)}{if (false)};
