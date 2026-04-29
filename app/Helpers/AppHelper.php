<?php

namespace App\Helpers;

class AppHelper
{
    private $READONLY = "";
    public static function instance()
    {
        return new AppHelper();
    }

    public function buildForm($form, $readonly = false)
    {
        if ($readonly) $this->READONLY = 'disabled';
        if ($form['type'] == 'radio') return $this->_formRadio($form);
        if ($form['type'] == 'checkbox') return $this->_formCheckBox($form);
        if ($form['type'] == 'select') return $this->_formSelect($form);
        $answer = $form['form_answer'][0]['answer'] ?? null;
        return <<<EOD
                <label class="form-label fw-bold required">{$form['question']}</label>
                <input type="{$form['type']}" class="form-control form-control-sm" name="{$form['id']}" value="$answer" $this->READONLY>
                EOD;
    }

    private function _formRadio($form): string
    {
        $answer = $form['form_answer'][0]['answer'] ?? null;
        $options = '';
        foreach ($form['form_option'] as $value) {
            $checked = $answer == $value['option'] ? 'checked' : '';
            $options .=
                <<<EOD
                <div class="form-check form-check-custom form-check-solid mb-1">
                    <input type="radio" id="customRadio{$value['id']}" name="{$form['id']}" value="{$value['option']}" class="form-check-input" $checked $this->READONLY>
                    <label class="form-check-label text-gray-800" for="customRadio{$value['id']}">{$value['option']}</label>
                </div>
                EOD;
        }
        return
            <<<EOD
            <label class="required fw-bold mb-3">{$form['question']}</label>
            $options
            EOD;
    }

    private function _formCheckBox($form): string
    {
        $answer = array_column($form['form_answer'], 'answer');
        $options = '';
        foreach ($form['form_option'] as $value) {
            $checked = in_array($value['option'], $answer) ? 'checked' : '';
            $options .=
                <<<EOD
                <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                    <input type="checkbox" id="customRadio{$value['id']}" name="{$form['id']}[]" value="{$value['option']}" class="form-check-input" $checked $this->READONLY>
                    <label class="form-check-label text-gray-800" for="customRadio{$value['id']}">{$value['option']}</label>
                </div>
                EOD;
        }
        return
            <<<EOD
            <label class="form-label fw-bold required">{$form['question']}</label>
            $options
            EOD;
    }

    private function _formSelect($form): string
    {
        $answer = $form['form_answer'][0]['answer'] ?? null;
        $options = "<select class='form-select form-select-solid' name='{$form["id"]}' $this->READONLY>";
        $options .= "<option selected disabled>- Pilih -</option>";
        foreach ($form['form_option'] as $value) {
            $selected = $answer == $value['option'] ? 'selected' : '';
            $options .= "<option $selected>{$value['option']}</option>";
        }
        $options .= "</select>";
        return
            <<<EOD
            <label class="form-label fw-bold required">{$form['question']}</label>
            $options
            EOD;
    }
}
