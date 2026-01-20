
Todo
- study /Fiuu/WORKER/gearmanworker/gmworker_channel_onboard_response.php as for actualy flow it will use this script, but for UAT testing will use this repo to mimic channel partner response to admin and tell me what does it do compare to our current script at function triggerChannelResponse()
- go thtough the currenct repo script at function triggerChannelResponse() to understand the process and tell me what does it do ?
-------------------------------------------------------------------------------------
Done 
- in app\Services\ManualChannelTrigger\ManualChannelTriggerService.php at function getSubmittedChannelApplications(), chnage the query to get the applications from ChannelApplication table instead of ChannelOfferMerchantDetails

- create new model ChannelApplication with table channel_application and here is the table structure

1	ca_id Primary	int(10)		UNSIGNED	No	None		AUTO_INCREMENT	Change Change	Drop Drop	
	2	merchantID	varchar(32)	utf8mb4_bin		No	None			Change Change	Drop Drop	
	3	ROC	varchar(50)	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	4	country	char(2)	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	5	channel	varchar(100)	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	6	type	enum('ONLINE', 'OFFLINE', 'BOTH')	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	7	name	varchar(128)	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	8	ob_status	enum('Submitted', 'Bank_Processing', 'Onboarded', ...	utf8mb4_unicode_ci		No	Submitted			Change Change	Drop Drop	
	9	eform_appid	int(10)		UNSIGNED	No	None			Change Change	Drop Drop	
	10	channel_add_on_id	int(10)		UNSIGNED	Yes	NULL			Change Change	Drop Drop	
	11	fpx_type	enum('D', 'Y', 'N', 'L')	utf8mb4_unicode_ci		Yes	NULL			Change Change	Drop Drop	
	12	mdr_rate	float(15,4)			Yes	0.0000			Change Change	Drop Drop	
	13	mdr_cost	float(15,4)			Yes	0.0000			Change Change	Drop Drop	
	14	onflexi	varchar(50)	utf8mb4_unicode_ci		Yes	NULL			Change Change	Drop Drop	
	15	fee_option	enum('default', 'rate', 'fee', 'both')	utf8mb4_unicode_ci		Yes	NULL			Change Change	Drop Drop	
	16	request_by	varchar(100)	utf8mb4_unicode_ci		No	None			Change Change	Drop Drop	
	17	request_date	datetime			No	None			Change Change	Drop Drop	
	18	send_date	datetime			Yes	NULL			Change Change	Drop Drop	
	19	import_date	datetime			Yes	NULL			Change Change	Drop Drop	
	20	import_by	varchar(100)	utf8mb4_unicode_ci		Yes	NULL			Change Change	Drop Drop	
	21	parent_company_name	varchar(128)	utf8mb4_unicode_ci		Yes	NULL			Change Change	Drop Drop	
	22	submission_id	int(10)		UNSIGNED	No	None			Change Change	Drop Drop	
	23	created_at	timestamp			No	CURRENT_TIMESTAMP			Change Change	Drop Drop	
	24	updated_at	timestamp		on update CURRENT_TIMESTAMP	No	CURRENT_TIMESTAMP		ON UPDATE CURRENT_TIMESTAMP	Change Change	Drop Drop	

- got relationship with Application using column eform_appid


---------------------------------------------------------------------------------------------

DONE
- create 1# API - trigger wc channel_onboard_bank_submission for specific channel MB2U_QRPay-Pull and MB2U_QRPay-Push
- to send task to gearman worker "channel_onboard_bank_submission" do check in /Fiuu/WORKER/gearmanworker/gmworker_channel_onboarding_bank_submission.php what are the parameters needed

- create 2# API - to mimic channel partner response to admin and proceed send task to wc channel_onboarding_manual same like in Fiuu/WORKER/gearmanworker/gmworker_channel_onboard_response.php
- will act as channel partner to send response to admin like what it do in Fiuu/WORKER/gearmanworker/gmworker_channel_onboard_response.php but in this case it will return the process extraced dummy data from email and send it to channel_onboarding_manual to continue process enablement. 
- do study the code in /Fiuu/WORKER/gearmanworker/gmworker_channel_onboard_response.php to understand the process

for 2b -use case for success
for 2c - partial
for 2d - failed

- in this repo, dont have yet gearmanworker send task to channel_onboarding_manual.
do study the code in Fiuu/ADMIN/web/onlinepayment.com.my/htdocs/NBepay/admin/channel_onboard/import_result.php on how to send task to gearmanworker.


