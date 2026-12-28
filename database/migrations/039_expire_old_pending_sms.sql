-- 039: expire old pending SMS logs so they are never retried weeks later

UPDATE sms_logs
   SET status = 'failed',
       next_retry_at = NULL,
       provider_response = CONCAT(COALESCE(provider_response, ''), ' [expired: older than 7 days]')
 WHERE status = 'pending'
   AND created_at < (NOW() - INTERVAL 7 DAY);
