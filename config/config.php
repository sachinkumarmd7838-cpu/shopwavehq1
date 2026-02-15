<?php

declare(strict_types=1);

// Basic application configuration

const APP_NAME = 'ShopWaveHQ';

// To force a specific base URL (recommended for production), set this variable to a full URL
// Example: set to 'https://example.com/myapp' to force the base URL.
$FORCE_BASE_URL = '';

if ($FORCE_BASE_URL !== '') {
	if (!defined('BASE_URL')) {
		define('BASE_URL', $FORCE_BASE_URL);
	}
} else {
	// Auto-detect a sensible BASE_URL when running in a web request.
	// Use the first path segment of SCRIPT_NAME so the base remains the
	// application root (not the current script directory). This avoids
	// producing different BASE_URL values when visiting admin pages which
	// would cause duplicated path segments and redirect loops.
	$computed = 'http://localhost';
	if (php_sapi_name() !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
		$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
		$host = $_SERVER['HTTP_HOST'];
		$script = $_SERVER['SCRIPT_NAME'] ?? '';

		// Determine the application root as the first path segment (e.g. '/Shopwavehq')
		$appRoot = '';
		$trimmed = trim($script, '/');
		if ($trimmed !== '') {
			$parts = explode('/', $trimmed);
			if (count($parts) > 0) {
				$appRoot = '/' . $parts[0];
			}
		}

		$computed = $scheme . '://' . $host . ($appRoot === '/' ? '' : $appRoot);
	}
	if (!defined('BASE_URL')) {
		define('BASE_URL', $computed);
	}
}

// Contact details (footer)
const CONTACT_EMAIL = 'sachinkumarmd7838@gmail.com';

// Admin notification targets
const ADMIN_ALERT_EMAIL = 'sachinkumarmd7838@gmail.com';
const ADMIN_WHATSAPP_NUMBER = '8130792903';

const DEFAULT_UPI_ID = '8130792903@upi';

const WHATSAPP_TOKEN = '';
const WHATSAPP_PHONE_NUMBER_ID = '';

const SMS_PROVIDER = 'FAST2SMS';
const SMS_API_KEY = '';
const SMS_SENDER_ID = '';

const RAZORPAY_KEY_ID = '';
const RAZORPAY_KEY_SECRET = '';
