# H_enrol_event: the enrolment is removed without core's event for the removal.
s{(\\core\\event\\user_enrolment_deleted::create\(.*?\]\))->trigger\(\);}{$1;}s;
