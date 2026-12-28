<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// Date box typed as dd/mm/yyyy (phase 36). Expects $dateId, $dateName, $dateValue (already dd/mm/yyyy or what
// the user typed) and optionally $dateRequired. assets/js/date-input.js adds the slashes and the picker.
?>
<div class="date-field" data-date-field>
    <div class="input-group">
        <input class="form-control" type="text" id="<?= product_escape($dateId) ?>" name="<?= product_escape($dateName) ?>" value="<?= product_escape($dateValue) ?>"
               placeholder="dd/mm/yyyy" inputmode="numeric" maxlength="10" autocomplete="off"<?= !empty($dateRequired) ? ' required' : '' ?> data-date-text>
        <button class="btn admin-btn-secondary" type="button" aria-label="Chọn ngày" title="Chọn ngày" hidden data-date-button><i class="bi bi-calendar3" aria-hidden="true"></i></button>
    </div>
    <input class="date-field-native" type="date" tabindex="-1" aria-hidden="true" data-date-native>
</div>
