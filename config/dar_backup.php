<?php

return [
    // Maximum unencrypted JSON size. Effective limit may be smaller based on PHP memory.
    // Deliberately capped in BackupLimits. Larger installations need external full backup.
    'max_payload_mib' => (int) env('DAR_BACKUP_MAX_MIB',60),
];
