-- 036: finish the mojibake repair.
-- Values that start with an ASCII placeholder ("{full_name} ...") were missed by the
-- leading-character match in 034/035, so this pass checks the whole value.

UPDATE customer_tiers SET name = 'برنزی' WHERE id = 1 AND name REGEXP '[ØÙÚÛÃÂâ]';
UPDATE customer_tiers SET name = 'نقرهای' WHERE id = 2 AND name REGEXP '[ØÙÚÛÃÂâ]';
UPDATE customer_tiers SET name = 'طلایی' WHERE id = 3 AND name REGEXP '[ØÙÚÛÃÂâ]';

UPDATE sms_settings SET purchase_template = 'سلام {full_name}، خرید شما به مبلغ {purchase_amount} ثبت شد و مبلغ {cashback_amount} ریال کش‌بک به کیف پول شما اضافه شد. موجودی کیف پول: {wallet_balance} ریال' WHERE id = 1 AND purchase_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET birthday_template = '{full_name} عزیز، تولدتان مبارک! از طرف {company_name} برای شما آرزوی سلامتی و شادی داریم.' WHERE id = 1 AND birthday_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET wallet_reduction_template = 'سلام {full_name}، مبلغ {purchase_amount} ریال از کیف پول شما کسر شد. موجودی جدید: {wallet_balance} ریال' WHERE id = 1 AND wallet_reduction_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET welcome_template = 'سلام {full_name} عزیز، عضویت شما در {company_name} ثبت شد.' WHERE id = 1 AND welcome_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET otp_template = 'کد ورود به پرتال کش‌بک {company_name}: {otp_code}' WHERE id = 1 AND otp_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET purchase_void_template = 'سلام {full_name}، خرید شما به مبلغ {purchase_amount} ابطال شد و مبلغ {cashback_amount} ریال از کیف پول کسر شد.' WHERE id = 1 AND purchase_void_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET referral_template = 'سلام {full_name}، مبلغ {cashback_amount} ریال بابت معرفی مشتری جدید به کیف پول شما اضافه شد.' WHERE id = 1 AND referral_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET service_template = 'سلام {full_name}، سرویس {service_type} شما در تاریخ {service_date} ثبت شد. مبلغ پرداختی: {paid_amount} ریال.' WHERE id = 1 AND service_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET contract_renewal_template = 'سلام {full_name}، قرارداد شماره {contract_number} شما تا {contract_ends_at} معتبر است. برای تمدید با ما تماس بگیرید.' WHERE id = 1 AND contract_renewal_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET due_date_template = 'آقای/خانم {full_name}
با سلام، سررسید پرداخت شما به مبلغ {due_amount} در تاریخ {due_date} می‌باشد. لطفاً در موعد مقرر نسبت به پرداخت اقدام فرمایید.
با تشکر
{company_name}' WHERE id = 1 AND due_date_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET due_date_reminder_template = 'آقای/خانم {full_name}
یادآوری: سررسید پرداخت شما به مبلغ {due_amount} در تاریخ {due_date} می‌باشد. لطفاً در موعد مقرر نسبت به پرداخت اقدام فرمایید.
با تشکر
{company_name}' WHERE id = 1 AND due_date_reminder_template REGEXP '[ØÙÚÛÃÂâ]';
UPDATE sms_settings SET cashback_expiry_template = 'آقای/خانم {full_name}
مبلغ {expiring_amount} ریال از کش‌بک شما در تاریخ {expiry_date} منقضی می‌شود. موجودی فعلی کیف پول: {wallet_balance} ریال. لطفاً پیش از این تاریخ از آن استفاده کنید.
با تشکر
{company_name}' WHERE id = 1 AND cashback_expiry_template REGEXP '[ØÙÚÛÃÂâ]';
