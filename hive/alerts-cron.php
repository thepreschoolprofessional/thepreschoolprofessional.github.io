<?php
/* THE HIVE — Bear Line daily reminders clock (Mrs. Bear 12/11/26).
   Hostinger cron calls this every 5 minutes. It only sends a reminder inside its hour, once per school per day
   (see hive_alert_due in alerts.inc.php), so calling it more often, or from a browser, never sends extra alerts. */
require_once __DIR__.'/alerts.inc.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
echo json_encode(['ok'=>true, 'sent'=>hive_alert_due()]);
