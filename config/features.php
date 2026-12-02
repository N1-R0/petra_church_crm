<?php

$givingEnabled = env('FEATURE_GIVING');

if ($givingEnabled === null) {
    $legacyDonations = env('FEATURE_DONATIONS', env('FEATURE_DONATION'));
    $givingEnabled = $legacyDonations !== null ? (bool) $legacyDonations : true;
} else {
    $givingEnabled = filter_var($givingEnabled, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $givingEnabled;
}

$boolFlag = static function (string $key, bool $default = true): bool {
    $val = env($key);
    if ($val === null) {
        return $default;
    }

    return filter_var($val, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $val;
};

return [
    'outreach' => $boolFlag('FEATURE_OUTREACH', true),
    'prayer' => $boolFlag('FEATURE_PRAYER', true),
    'testimonies' => $boolFlag('FEATURE_TESTIMONIES', true),
    'giving' => (bool) $givingEnabled,
    'donations' => (bool) $givingEnabled,
    'finance_portal' => $boolFlag('FEATURE_FINANCE_PORTAL', true) && (bool) $givingEnabled,
    'giving_privacy_threshold' => (int) env('GIVING_PRIVACY_THRESHOLD', 5),
    'pastor_aggregate_giving_access' => (bool) env('PASTOR_AGGREGATE_GIVING_ACCESS', false),
];
