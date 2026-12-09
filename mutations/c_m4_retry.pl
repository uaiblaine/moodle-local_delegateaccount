# C_M4_retry: a lock timeout in the observer is dropped instead of handed to a task core retries.
s{\n\s*\\core\\task\\manager::queue_adhoc_task\(\$task, true\);}{};
