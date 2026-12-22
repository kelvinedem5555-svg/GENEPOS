<?php

namespace App\Settings;

use App\Classes\FormInput;
use App\Classes\SettingForm;
use App\Services\Helper;
use App\Services\SettingsPage;

class SmsSettings extends SettingsPage
{
    const IDENTIFIER = 'sms';

    const AUTOLOAD = true;

    public function __construct()
    {
        $this->form = SettingForm::form(
            title: __( 'SMS Settings' ),
            description: __( 'Configure SMS notifications sent to customers.' ),
            tabs: SettingForm::tabs(
                $this->getGeneralSettings(),
                $this->getProviderSettings(),
                $this->getOrderSettings(),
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
                    label: __( 'Enable SMS' ),
                    name: 'ns_sms_enabled',
                    options: Helper::kvToJsOptions( [
                        'yes' => __( 'Yes' ),
                        'no' => __( 'No' ),
                    ] ),
                    value: ns()->option->get( 'ns_sms_enabled', 'no' ),
                    description: __( 'Master switch for all SMS notifications.' ),
                ),
                FormInput::select(
                    label: __( 'SMS Provider' ),
                    name: 'ns_sms_provider',
                    options: Helper::kvToJsOptions( [
                        'arkesel' => __( 'Arkesel (Ghana)' ),
                        'hubtel' => __( 'Hubtel (Ghana)' ),
                    ] ),
                    value: ns()->option->get( 'ns_sms_provider', 'arkesel' ),
                    description: __( 'Choose which gateway sends the messages.' ),
                ),
                FormInput::text(
                    label: __( 'Sender ID' ),
                    name: 'ns_sms_sender_id',
                    value: ns()->option->get( 'ns_sms_sender_id', 'GenePOS' ),
                    description: __( 'The name shown on the recipient handset. Keep it under 11 characters.' ),
                ),
            )
        );
    }

    public function getProviderSettings()
    {
        return SettingForm::tab(
            label: __( 'Provider' ),
            identifier: 'provider',
            fields: SettingForm::fields(
                FormInput::password(
                    label: __( 'Arkesel API Key' ),
                    name: 'ns_sms_arkesel_api_key',
                    value: ns()->option->get( 'ns_sms_arkesel_api_key', '' ),
                    description: __( 'Generate one from your Arkesel dashboard.' ),
                ),
                FormInput::text(
                    label: __( 'Hubtel Client ID' ),
                    name: 'ns_sms_hubtel_client_id',
                    value: ns()->option->get( 'ns_sms_hubtel_client_id', '' ),
                    description: __( 'Found under Programmable SMS on your Hubtel dashboard.' ),
                ),
                FormInput::password(
                    label: __( 'Hubtel Client Secret' ),
                    name: 'ns_sms_hubtel_client_secret',
                    value: ns()->option->get( 'ns_sms_hubtel_client_secret', '' ),
                    description: __( 'Paired with the Client ID above.' ),
                ),
                FormInput::text(
                    label: __( 'Hubtel Endpoint' ),
                    name: 'ns_sms_hubtel_endpoint',
                    value: ns()->option->get( 'ns_sms_hubtel_endpoint', 'https://api.hubtel.com/v1/messages/send' ),
                    description: __( 'Override only if Hubtel gave you a different send URL.' ),
                ),
            )
        );
    }

    public function getOrderSettings()
    {
        return SettingForm::tab(
            label: __( 'Order SMS' ),
            identifier: 'order-sms',
            fields: SettingForm::fields(
                FormInput::switch(
                    label: __( 'SMS On Sale' ),
                    name: 'ns_pos_order_sms',
                    options: Helper::kvToJsOptions( [
                        'yes' => __( 'Yes' ),
                        'no' => __( 'No' ),
                    ] ),
                    value: ns()->option->get( 'ns_pos_order_sms', 'no' ),
                    description: __( 'Text the customer a receipt as soon as an order is paid. Requires the customer phone number.' ),
                ),
                FormInput::textarea(
                    label: __( 'Receipt Template' ),
                    name: 'ns_sms_order_template',
                    value: ns()->option->get( 'ns_sms_order_template', __( 'Thank you for shopping at {store}. Order {code}: {total}.' ) ),
                    description: __( 'Available placeholders: {store}, {code}, {total}.' ),
                ),
            )
        );
    }
}
