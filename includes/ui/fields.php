<?php
/**
 * Pantau Api — Form Fields
 *
 * Field builders that carry their own label, hint, required marker and ARIA
 * wiring. Building a form by hand is how required-markers and `for`/`id`
 * pairs drift out of sync; these make the correct thing the easy thing.
 */

/**
 * Wraps a control with its label and hint.
 *
 * @param array $o 'id','label','control'(html),'hint','required','error','hintId'
 */
function fgField(array $o): string
{
    $id       = $o['id'] ?? '';
    $label    = $o['label'] ?? '';
    $control  = $o['control'] ?? '';
    $hint     = $o['hint'] ?? '';
    $required = !empty($o['required']);
    $error    = $o['error'] ?? '';
    $hintId   = $id . '-hint';

    $html = '<div class="field">';
    $html .= '<label class="field-label" for="' . e($id) . '">' . e($label)
           . ($required ? ' <span class="req" aria-hidden="true">*</span>' : '')
           . '</label>';
    $html .= $control;

    if ($hint !== '') {
        $html .= '<p class="field-hint" id="' . e($hintId) . '">' . e($hint) . '</p>';
    }
    if ($error !== '') {
        $html .= '<p class="field-error" role="alert">'
               . fg_icon('alert-circle') . '<span>' . e($error) . '</span></p>';
    }
    return $html . '</div>';
}

/** A plain text-ish input. */
function fgInput(array $o): string
{
    $type = $o['type'] ?? 'text';
    $id   = $o['id'] ?? '';
    $attrs = [
        'class="input' . (!empty($o['mono']) ? ' t-mono' : '') . '"',
        'type="' . e($type) . '"',
        'id="' . e($id) . '"',
        'name="' . e($o['name'] ?? $id) . '"',
    ];
    if (!empty($o['required'])) $attrs[] = 'required';
    if (!empty($o['placeholder'])) $attrs[] = 'placeholder="' . e($o['placeholder']) . '"';
    if (!empty($o['value'])) $attrs[] = 'value="' . e($o['value']) . '"';
    if (!empty($o['autocomplete'])) $attrs[] = 'autocomplete="' . e($o['autocomplete']) . '"';
    if (!empty($o['inputmode'])) $attrs[] = 'inputmode="' . e($o['inputmode']) . '"';
    if (!empty($o['step'])) $attrs[] = 'step="' . e($o['step']) . '"';
    if (!empty($o['autofocus'])) $attrs[] = 'autofocus';
    if (!empty($o['describedby'])) $attrs[] = 'aria-describedby="' . e($o['describedby']) . '"';

    return '<input ' . implode(' ', $attrs) . '>';
}

function fgTextarea(array $o): string
{
    $id = $o['id'] ?? '';
    return '<textarea class="textarea" id="' . e($id) . '" name="' . e($o['name'] ?? $id) . '" rows="'
        . (int)($o['rows'] ?? 3) . '" placeholder="' . e($o['placeholder'] ?? '') . '">'
        . e($o['value'] ?? '') . '</textarea>';
}

/**
 * A radio group rendered as large tappable cards.
 *
 * @param array $o 'name','options'=>[['value','label','help','dot']],'selected'
 */
function fgChoiceCards(array $o): string
{
    $name = $o['name'] ?? '';
    $selected = $o['selected'] ?? '';
    $html = '<div class="choice-grid">';

    foreach ($o['options'] as $opt) {
        $value = $opt['value'];
        $checked = ($selected === '' ? !empty($opt['default']) : $selected === $value);
        $html .= '<label class="choice">'
               . '<input type="radio" name="' . e($name) . '" value="' . e($value) . '"'
               . ($checked ? ' checked' : '') . '>'
               . '<span class="choice-body">'
               . '<span class="choice-dot" style="background:' . e($opt['dot'] ?? '#78716c') . '"></span>'
               . '<span class="choice-name">' . e($opt['label']) . '</span>'
               . (!empty($opt['help']) ? '<span class="choice-sub">' . e($opt['help']) . '</span>' : '')
               . '</span></label>';
    }
    return $html . '</div>';
}

/**
 * Severity choices with brand-consistent dots. One call, correct semantics.
 */
function fgSeverityChoices(string $selected = 'medium'): string
{
    $dots = ['low' => '#16a34a', 'medium' => '#ca8a04', 'high' => '#f97316', 'critical' => '#dc2626'];
    $options = [];
    foreach ($dots as $value => $dot) {
        $options[] = [
            'value'  => $value,
            'label'  => fgSeverityLabel($value),
            'help'   => fgSeverityHelp($value),
            'dot'    => $dot,
            'default' => $value === 'medium',
        ];
    }
    return fgChoiceCards(['name' => 'severity', 'options' => $options, 'selected' => $selected]);
}

/**
 * Photo dropzone. Keyboard-operable and labelled.
 *
 * @param array $o 'inputId','label','help','previewId'
 */
function fgPhotoDropzone(array $o = []): string
{
    $inputId   = $o['inputId'] ?? 'photo-input';
    $previewId = $o['previewId'] ?? 'photo-preview';
    $labelId   = $inputId . '-label';
    $helpId    = $inputId . '-help';

    return '<div class="dropzone" id="' . e($inputId) . '-zone" role="button" tabindex="0"'
        . ' aria-labelledby="' . e($labelId) . '" aria-describedby="' . e($helpId) . '">'
        . '<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"'
        . ' class="sr-only" id="' . e($inputId) . '">'
        . '<span class="dropzone-icon">' . fg_icon('camera') . '</span>'
        . '<span class="dropzone-title" id="' . e($labelId) . '">Tap to add a photo</span>'
        . '<span class="dropzone-help" id="' . e($helpId) . '">JPG, PNG or WebP · up to 5 MB · optional</span>'
        . '<img id="' . e($previewId) . '" class="photo-preview mt-4" hidden alt="Photo you selected">'
        . '</div>';
}
