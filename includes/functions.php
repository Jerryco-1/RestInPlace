<?php
/** Escape output for HTML */
function h(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Human-readable plot type */
function plot_type_label(string $type): string {
    return match($type) {
        'ground_lot'       => 'Ground Lot',
        'lawn_lot'         => 'Lawn Lot',
        'apartment_niche'  => 'Apartment Niche',
        'bone_vault'       => 'Bone Vault',
        default            => ucfirst(str_replace('_', ' ', $type)),
    };
}

/** Badge HTML for plot status */
function plot_status_badge(string $status): string {
    $map = [
        'available'   => 'badge-available',
        'reserved'    => 'badge-reserved',
        'occupied'    => 'badge-occupied',
        'maintenance' => 'badge-maintenance',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst($status) . '</span>';
}

/** Badge HTML for reservation status */
function reservation_status_badge(string $status): string {
    $map = [
        'pending_payment' => 'badge-warning',
        'active'          => 'badge-available',
        'cancelled'       => 'badge-occupied',
        'completed'       => 'badge-secondary',
    ];
    $cls   = $map[$status] ?? 'badge-secondary';
    $label = ucfirst(str_replace('_', ' ', $status));
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

/** Generate a unique reservation number: RES-YYYYMMDD-XXXXX */
function generate_reservation_no(): string {
    return 'RES-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

/** Generate a CSRF token and store it in the session */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verify a submitted CSRF token; die on failure */
function csrf_verify(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
        http_response_code(403);
        die('Invalid or missing CSRF token.');
    }
}

/** Redirect with a flash message stored in session */
function redirect(string $url, string $type = 'success', string $message = ''): never {
    if ($message) {
        $_SESSION['flash_type'] = $type;
        $_SESSION['flash_msg']  = $message;
    }
    header('Location: ' . $url);
    exit;
}

/** Render and clear flash message */
function flash(): string {
    if (empty($_SESSION['flash_msg'])) return '';
    $type = h($_SESSION['flash_type'] ?? 'info');
    $msg  = h($_SESSION['flash_msg']);
    unset($_SESSION['flash_type'], $_SESSION['flash_msg']);
    return "<div class=\"alert alert-{$type}\">{$msg}</div>";
}

/** Sanitize a string input */
function clean(mixed $val): string {
    return trim(strip_tags((string)$val));
}

/** Format date nicely */
function fmt_date(?string $date): string {
    if (!$date) return '—';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('M j, Y') : $date;
}

/** Render a hidden CSRF input field */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}
