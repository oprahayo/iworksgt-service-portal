<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||!in_array('--apply',$argv,true))exit("CLI --apply required\n");
define('IWORKS_SCHEMA_MIGRATION',true);
require __DIR__.'/../app/bootstrap.php';
db_execute("CREATE TABLE IF NOT EXISTS mobile_push_devices (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL, endpoint_hash CHAR(64) NOT NULL,
 device_token CHAR(64) NOT NULL,password_marker CHAR(64) NOT NULL,
 subscription_json TEXT NOT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,
 UNIQUE KEY push_endpoint(endpoint_hash),KEY push_user(user_id),KEY push_device(device_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
db_execute("CREATE TABLE IF NOT EXISTS mobile_push_queue (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,device_id BIGINT UNSIGNED NOT NULL,
 notification_id BIGINT UNSIGNED NOT NULL,status VARCHAR(12) NOT NULL DEFAULT 'pending',
 attempts INT UNSIGNED NOT NULL DEFAULT 0,next_attempt_at DATETIME NOT NULL,created_at DATETIME NOT NULL,
 UNIQUE KEY push_once(device_id,notification_id),KEY push_due(status,next_attempt_at),
 CONSTRAINT mobile_push_device_fk FOREIGN KEY(device_id) REFERENCES mobile_push_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "PASS mobile push schema; delivery remains disabled.\n";
