<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

use Solspace\Addons\FreeformNext\Library\Composer\Components\FieldInterface;
use Solspace\Addons\FreeformNext\Library\Composer\Components\Form;
use Solspace\Addons\FreeformNext\Model\SubmissionModel;

class Freeform_duplicate_registration_ext
{
    const VERSION = '1.0.2';
    const UNIQUE_PARAM = 'unique';
    const UNIQUE_MESSAGE_PARAM = 'unique_message';
    const ERROR_LANG_KEY = 'freeform_duplicate_registration_duplicate_email';

    public $settings = array();
    public $version = self::VERSION;

    public function __construct($settings = array())
    {
        $this->settings = is_array($settings) ? $settings : array();
    }

    public function activate_extension()
    {
        foreach ($this->hooks() as $method => $hook) {
            ee('Model')->make('Extension', array(
                'class' => __CLASS__,
                'method' => $method,
                'hook' => $hook,
                'settings' => $this->defaultSettings(),
                'priority' => 10,
                'version' => $this->version,
                'enabled' => 'y',
            ))->save();
        }
    }

    public function disable_extension()
    {
        ee('Model')->get('Extension')
            ->filter('class', __CLASS__)
            ->delete();

        return true;
    }

    public function update_extension($current = '')
    {
        if ($current === '' || version_compare($current, $this->version, '<')) {
            ee()->db
                ->where('class', __CLASS__)
                ->update('extensions', array('version' => $this->version));
        }

        return true;
    }

    /**
     * Adds a frontend field error during Freeform's normal validation pass.
     *
     * @param Form $form
     */
    public function form_validate(Form $form)
    {
        $uniqueFieldHandle = $this->getUniqueFieldHandle();

        if ($uniqueFieldHandle === '') {
            return;
        }

        $emailField = $this->getEmailFieldFromForm($form, $uniqueFieldHandle);

        if (! $emailField) {
            return;
        }

        $email = $this->normalizeEmail($emailField->getValue());

        if ($email !== '' && $this->emailExists($form->getId(), $email, $emailField->getId())) {
            $emailField->addError($this->duplicateMessage());
        }
    }

    /**
     * Backstop for direct submission saves, CP edits, or custom flows.
     *
     * @param SubmissionModel $model
     * @param bool            $isNew
     *
     * @return bool
     */
    public function submission_before_save(SubmissionModel $model, $isNew)
    {
        $uniqueFieldHandle = $this->getUniqueFieldHandle();

        if ($uniqueFieldHandle === '') {
            return true;
        }

        $form = $model->getForm();

        if (! $form) {
            return true;
        }

        $emailField = $this->getEmailFieldFromForm($form->getForm(), $uniqueFieldHandle);

        if (! $emailField) {
            return true;
        }

        try {
            $email = $this->normalizeEmail($model->getFieldValue($emailField->getHandle()));
        } catch (\Exception $e) {
            return true;
        }

        if ($email === '') {
            return true;
        }

        if (! $this->emailExists($model->formId, $email, $emailField->getId(), $model->id)) {
            return true;
        }

        ee()->extensions->end_script = true;
        ee()->extensions->last_call = $this->duplicateMessage();

        return false;
    }

    private function hooks()
    {
        return array(
            'form_validate' => 'freeform_next_form_validate',
            'submission_before_save' => 'freeform_next_submission_before_save',
        );
    }

    private function defaultSettings()
    {
        return array();
    }

    /**
     * @param Form $form
     * @param string $fieldHandle
     *
     * @return \Solspace\Addons\FreeformNext\Library\Composer\Components\AbstractField|null
     */
    private function getEmailFieldFromForm(Form $form, $fieldHandle)
    {
        $field = $form->get($fieldHandle);

        if (! $field || $field->getType() !== FieldInterface::TYPE_EMAIL) {
            return null;
        }

        return $field;
    }

    private function getUniqueFieldHandle()
    {
        if (! isset(ee()->TMPL)) {
            return '';
        }

        return trim((string) ee()->TMPL->fetch_param(self::UNIQUE_PARAM, ''));
    }

    private function emailExists($formId, $email, $fieldId, $excludeSubmissionId = null)
    {
        $column = SubmissionModel::getFieldColumnName($fieldId);
        $columnSql = 'LOWER(' . ee()->db->protect_identifiers($column) . ')';
        $emailJson = json_encode(array($email));

        ee()->db
            ->select('id')
            ->from(SubmissionModel::TABLE)
            ->where('formId', (int) $formId)
            ->where(
                '(' . $columnSql . ' = ' . ee()->db->escape($email)
                . ' OR ' . $columnSql . ' = ' . ee()->db->escape($emailJson) . ')',
                null,
                false
            )
            ->limit(1);

        if ($excludeSubmissionId) {
            ee()->db->where('id !=', (int) $excludeSubmissionId);
        }

        return ee()->db->get()->num_rows() > 0;
    }

    private function normalizeEmail($email)
    {
        if (is_array($email)) {
            $email = reset($email);
        }

        return strtolower(trim((string) $email));
    }

    private function duplicateMessage()
    {
        if (isset(ee()->TMPL)) {
            $message = trim((string) ee()->TMPL->fetch_param(self::UNIQUE_MESSAGE_PARAM, ''));

            if ($message !== '') {
                return $message;
            }
        }

        ee()->lang->loadfile('freeform_duplicate_registration');

        return lang(self::ERROR_LANG_KEY);
    }
}

// EOF
