<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Phase 54: keeps the admin list state (search, filter, page) across POST actions so the redirect
// returns to the page being viewed. Only allowlisted keys are kept; the target page is fixed in code.
// Rules: 'page' and 'id' = whole number >= 1 (0 / empty = no filter, dropped), 'text:N' = text up to N
// characters, an array = one of the listed values.
function admin_return_state($source, array $rules): array
{
    if (!is_array($source)) return [];
    $state = [];
    foreach ($rules as $key => $rule) {
        $value = $source[$key] ?? null;
        if (is_int($value)) $value = (string) $value;
        if (!is_string($value)) continue;
        $value = trim($value);
        if ($value === '' || !mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $value)) continue;
        if (is_array($rule)) {
            if (in_array($value, $rule, true)) $state[$key] = $value;
        } elseif ($rule === 'page' || $rule === 'id') {
            if (preg_match('/\A[1-9][0-9]{0,9}\z/', $value) && (int) $value <= 2147483647) $state[$key] = (int) $value;
        } elseif (preg_match('/\Atext:([1-9][0-9]*)\z/', $rule, $match)) {
            $state[$key] = mb_substr($value, 0, (int) $match[1], 'UTF-8');
        }
    }
    if (($state['page'] ?? null) === 1) unset($state['page']);
    return $state;
}

// $page is always a fixed admin file name chosen by the controller, never request data.
function admin_return_path(string $page, array $state): string
{
    return $page . ($state ? '?' . http_build_query($state, '', '&', PHP_QUERY_RFC3986) : '');
}

// Hidden inputs return[key] for POST forms (the view prints them; values are escaped).
function admin_return_inputs(array $state): string
{
    $html = '';
    foreach ($state as $key => $value) {
        $html .= '<input type="hidden" name="return[' . htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') . ']" value="'
            . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }
    return $html;
}

// Link to an add / edit form (fixed file name) that carries the list state as return[key].
function admin_form_url(string $page, ?int $id, array $state): string
{
    $query = http_build_query(array_filter(['id' => $id, 'return' => $state]), '', '&', PHP_QUERY_RFC3986);
    return $page . ($query !== '' ? '?' . $query : '');
}
