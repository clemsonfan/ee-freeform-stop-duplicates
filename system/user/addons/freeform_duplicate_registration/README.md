# Freeform Duplicate Registration

Freeform Duplicate Registration is an ExpressionEngine extension for Solspace Freeform Next. It prevents a visitor from submitting the same Freeform form more than once with the same email address.

The extension is opt-in per `{exp:freeform_next:form}` tag. Add a `unique` parameter to the form tag, set it to the email field handle you want checked, and duplicate submissions for that form will be blocked before they are saved.

## Features

- Prevents duplicate Freeform Next submissions by email address.
- Runs only on form tags that include the `unique` parameter.
- Lets each form choose its own unique email field handle.
- Lets each form choose its own duplicate-registration error message.
- Adds the duplicate message to the Freeform email field validation errors.
- Blocks the save with Freeform Next's `freeform_next_submission_before_save` hook as a final backstop.
- Handles Freeform Next email values stored as JSON arrays in the submissions table.
- Compares email addresses case-insensitively.

## Requirements

- ExpressionEngine 7
- Solspace Freeform Next 3

## Installation

1. Copy the `freeform_duplicate_registration` folder into:

   ```text
   system/user/addons/
   ```

2. In the ExpressionEngine control panel, go to **Developer > Add-Ons**.

3. Find **Freeform Duplicate Registration** and click **Install**.

4. Add the `unique` parameter to each Freeform Next form tag that should block duplicate registrations.

5. Make sure your template renders Freeform field errors for the unique field. For example:

   ```html
   {if field:email:has_errors}
       <div class="form__error">{field:email:render_errors}</div>
   {/if}
   ```

## Tag Parameters

### `unique=`

Required to enable duplicate checking for a form tag.

Set this to the Freeform field handle that should be unique. This field must be a Freeform email field.

```html
{exp:freeform_next:form form="your_form_handle" unique="email"}
    ...
{/exp:freeform_next:form}
```

If `unique` is omitted or empty, the extension does nothing for that form tag.

### `unique_message=`

Optional custom error message for duplicate registrations.

```html
{exp:freeform_next:form
    form="your_form_handle"
    unique="email"
    unique_message="You have already registered."
}
    ...
{/exp:freeform_next:form}
```

If `unique_message` is omitted or empty, the extension uses the default language file message:

```text
Email address has already been used.
```

## Example

```html
{exp:freeform_next:form
    form="your_form_handle"
    unique="email"
    unique_message="You have already registered."
}
    <label for="email">Email</label>
    <input type="email" name="email" value="{field:email:value}" required>

    {if field:email:has_errors}
        <div class="form__error">{field:email:render_errors}</div>
    {/if}

    <button type="submit">Submit</button>
{/exp:freeform_next:form}
```

## Notes

- Duplicate checks are scoped to the current Freeform form. The same email can still be used on a different Freeform form unless that form also has its own `unique` parameter.
- The field named in `unique` must be a Freeform email field. If the handle does not exist, or points to a non-email field, the extension will not block the submission.
- Freeform's rendered field errors should be used if you want custom duplicate messages to appear to the visitor.

## Changelog

### 1.0.2

- Added support for the `unique_message` tag parameter.
- Duplicate error messages can now be customized per Freeform form tag.
- The language file message remains the fallback.

### 1.0.1

- Added support for the `unique` tag parameter.
- Duplicate checking became opt-in per Freeform form tag.
- The `unique` parameter defines which email field handle should be checked.

### 1.0.0

- Initial extension build.
- Registered Freeform Next validation and before-save hooks.
- Added duplicate email checking against existing Freeform submissions.
- Added default duplicate-registration language message.
