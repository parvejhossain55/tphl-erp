<?php
/**
 * WACloud WhatsApp API Configuration
 *
 * Portal: https://pro.wacloud.app/developer
 * Rate Limits: 60 req/min, 1,000/hr, 10,000/day per API key.
 *
 * Replace `api_key` with your live unmasked WACloud API key before sending
 * real WhatsApp messages. Set `testing_mode` to true for dry-run testing.
 */
return [
    'base_url'     => 'https://pro.wacloud.app/api',
    'api_key'      => 'ABWCNb1P5cA6b7sEpoLWQlDEFz8CL5AE',
    'instance_id'  => 'wa_Tqmb81AEaVRnX20G',
    'testing_mode' => false,
    'timeout'      => 30,
];