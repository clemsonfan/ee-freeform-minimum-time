# Freeform Minimum Completion Time

![Freeform Minimum Completion Time icon](icon.svg)

An ExpressionEngine add-on that adds a minimum completion time to Freeform Next forms. Submissions received before the configured interval are treated as spam, helping catch bots that submit immediately after a form is rendered.

## Requirements

- ExpressionEngine 7.2 or newer
- PHP 8.2 or newer
- Freeform Next installed and enabled

## Installation

1. Copy this repository to `system/user/addons/freeform_min_time`.
2. In the ExpressionEngine Control Panel, open **Developer → Add-ons**.
3. Install **Freeform Minimum Completion Time**.
4. Set the minimum completion time in `system/user/config/config.php`.

```php
$config['freeform_min_completion_time_seconds'] = 5;
```

The default is 5 seconds when the setting is missing or invalid. Set it to `0` to disable the check.

## How it works

When Freeform renders a form, the add-on adds a signed token containing the render time. The token is bound to the current form and ExpressionEngine session. On submission, the add-on checks the elapsed time before Freeform processes file fields.

Submissions below the configured minimum are marked as spam. Freeform's **Block like successful post** setting controls the response:

- **Enabled:** the visitor receives the normal successful response.
- **Disabled:** the visitor sees a validation error asking them to wait before submitting.

If Freeform's spam folder is enabled, these submissions may be recorded there. Freeform does not send notifications or run integrations for submissions marked as spam.

For multi-page forms, the timer starts when the submitted page is rendered.

## Caching

The token is tied to the visitor's ExpressionEngine session. Exclude pages with Freeform forms from shared full-page caching, or configure the cache to render the token separately for each visitor. Otherwise, visitors may receive a token issued for another session and have their submission marked as spam.

