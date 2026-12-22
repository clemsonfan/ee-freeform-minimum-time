<?php

use ExpressionEngine\Service\Addon\Installer;

class Freeform_min_time_upd extends Installer
{
    public $has_cp_backend = 'n';
    public $has_publish_fields = 'n';

    public $methods = [
        [
            'method' => 'addSubmissionWaitToken',
            'hook' => 'freeform_next_form_render_opening_tag',
            'priority' => 20,
            'enabled' => 'y',
        ],
        [
            'method' => 'validateSubmissionWait',
            'hook' => 'freeform_next_form_validate',
            'priority' => 20,
            'enabled' => 'y',
        ],
    ];

    public function install()
    {
        parent::install();

        return true;
    }

    public function update($current = '')
    {
        parent::update($current);

        return true;
    }

    public function uninstall()
    {
        parent::uninstall();

        return true;
    }
}
