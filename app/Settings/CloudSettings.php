<?php

namespace App\Settings;

use App\Classes\FormInput;
use App\Classes\SettingForm;
use App\Services\Helper;
use App\Services\SettingsPage;

class CloudSettings extends SettingsPage
{
    const IDENTIFIER = 'cloud';

    const AUTOLOAD = true;

    public function __construct()
    {
        $this->form = SettingForm::form(
            title: __( 'Cloud Sync Settings' ),
            description: __( 'Mirror the store data to a cloud database (Supabase) whenever there is data to send.' ),
            tabs: SettingForm::tabs(
                $this->getGeneralSettings(),
                $this->getConnectionSettings(),
            )
        );
    }

    public function getGeneralSettings()
    {
        return SettingForm::tab(
            label: __( 'General' ),
            identifier: 'general',
            fields: SettingForm::fields(
                FormInput::switch(
                    label: __( 'Enable Cloud Sync' ),
                    name: 'ns_cloud_enabled',
                    options: Helper::kvToJsOptions( [
                        'yes' => __( 'Yes' ),
                        'no' => __( 'No' ),
                    ] ),
                    value: ns()->option->get( 'ns_cloud_enabled', 'no' ),
                    description: __( 'When enabled, paid sales trigger a background sync to the cloud database.' ),
                ),
            )
        );
    }

    public function getConnectionSettings()
    {
        return SettingForm::tab(
            label: __( 'Connection' ),
            identifier: 'connection',
            fields: SettingForm::fields(
                FormInput::textarea(
                    label: __( 'Connection String' ),
                    name: 'ns_cloud_url',
                    value: ns()->option->get( 'ns_cloud_url', '' ),
                    description: __( 'Easiest option: paste the URI Supabase shows under Project Settings > Database > Connection string (starts with postgresql://). When filled, it overrides the fields below.' ),
                ),
                FormInput::text(
                    label: __( 'Database Host' ),
                    name: 'ns_cloud_host',
                    value: ns()->option->get( 'ns_cloud_host', '' ),
                    description: __( 'Supabase host, like db.xxxxx.supabase.co. Found under Project Settings > Database.' ),
                ),
                FormInput::text(
                    label: __( 'Database Port' ),
                    name: 'ns_cloud_port',
                    value: ns()->option->get( 'ns_cloud_port', '5432' ),
                    description: __( 'Use 5432 for a direct connection, 6543 for the connection pooler.' ),
                ),
                FormInput::text(
                    label: __( 'Database Name' ),
                    name: 'ns_cloud_database',
                    value: ns()->option->get( 'ns_cloud_database', 'postgres' ),
                    description: __( 'Usually postgres on Supabase.' ),
                ),
                FormInput::text(
                    label: __( 'Database Username' ),
                    name: 'ns_cloud_username',
                    value: ns()->option->get( 'ns_cloud_username', 'postgres' ),
                    description: __( 'Usually postgres on Supabase.' ),
                ),
                FormInput::password(
                    label: __( 'Database Password' ),
                    name: 'ns_cloud_password',
                    value: ns()->option->get( 'ns_cloud_password', '' ),
                    description: __( 'The database password set when the Supabase project was created.' ),
                ),
            )
        );
    }
}
