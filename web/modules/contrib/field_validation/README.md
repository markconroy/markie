# CONTENTS OF THE FILE
----------------------

* Introduction
* Requirements
* Recommended modules
* Installation
* Configuration
* Upgrading from 8.x-1.x
* Security
* Developer notes
* Maintainers


# INTRODUCTION
--------------

The Field validation module allows you to specify validation rules for
field instances. This module adds an extra tab to each field instance,
allowing you to specify validation rules for your field instances.

  * For a full description of the module, visit the project page:
    https://drupal.org/project/field_validation

  * To submit bug reports and feature suggestions, or to track changes:
    https://drupal.org/project/issues/field_validation


# REQUIREMENTS
--------------

This module doesn't have any requirements.


# RECOMMENDED MODULES
---------------------

* Clientside validation (http://drupal.org/project/clientside_validation)
  This module adds clientside validation (aka "Ajax form validation")
  for all forms and webforms using jquery.validate.


# INSTALLATION
--------------

* Install as you would normally install a contributed Drupal module. Visit:
  https://www.drupal.org/node/1897420
  for further information.


# CONFIGURATION
---------------

Go to Home >> Administration >> Structure >> Field Validation.
Click on "Add field validation rule set" button. Select the entity type and
bundle of the field which you want to apply the validation.

Things to know when you set up rules:

* Rules only show errors on a form for fields that are on that form
  display. A rule on a hidden field does not stop the form from saving.
* On a field with a fixed number of values (for example 3), a NotBlank rule
  requires every value to be filled in, not just the first one.
* The Length rule counts the stored value. For formatted text that includes
  the HTML markup, so `<p>abc</p>` is 10 characters, not 3.
* The default messages do not name the field. Set a custom message when a
  form has several rules.


# UPGRADING FROM 8.x-1.x
------------------------

3.x rebuilt every validation rule on top of Symfony's Constraint API and
gave each one a new plugin ID. The original 8.x-1.x rule plugins now live in
the **Field Validation legacy** submodule (`field_validation_legacy`), under
their original plugin IDs. Rule set config (`field_validation.rule_set.*`)
is unchanged between 8.x-1.1 and 3.x.

Upgrade like this:

1. Update Drupal core first if Composer refuses to install 3.x because of a
   core security advisory.
2. `composer require drupal/field_validation:^3.0`
3. `drush updatedb`. Since 3.0.2 the update enables `field_validation_legacy`
   when a rule set uses an 8.x-1.x rule, so those rules keep validating
   exactly as before.
4. If you manage configuration in code, export it (`drush config:export`)
   and commit it. Otherwise the next configuration import uninstalls
   `field_validation_legacy` again.

On 3.0.0 and 3.0.1 that update does not exist: enable
`field_validation_legacy` yourself before or right after the code update.
Without it, every page of the site returns an error until it is enabled.

Since 3.0.2, a rule set that uses a rule plugin which does not exist is
skipped instead of breaking the site. Its fields are not validated, the
problem is logged, and the status report lists the rule set.

`field_validation_legacy` is a frozen copy of the 8.x-1.1 code, kept only
for this transition. It receives no new features and no fixes beyond what's
needed to keep it running on supported Drupal core versions. Rebuild your
rule sets with the Constraint-API rules, then uninstall it. Since 3.0.2,
uninstalling it removes only the 8.x-1.x rules from each rule set; the
other rules stay. On older versions it deletes every rule set that still
contains an 8.x-1.x rule.

For any *new* rules, use the Constraint-API-based rules shipped in the main
`field_validation` module instead — they are the actively maintained set
going forward. `field_validation_legacy` exists for backward compatibility
only; see
[#3377899](https://www.drupal.org/project/field_validation/issues/3377899).


# SECURITY
----------

The "administer field validation rule set" permission is marked restricted
because two bundled rule types execute admin-entered code as part of
validation:

* **Callback constraint** — invokes an admin-entered "Class::method" static
  callable directly against the field value.
* **Expression constraint** — evaluates an admin-entered expression-language
  string against the field value.

Both rule types are gated behind the same permission as ordinary rules like
Length or Regex, so granting it means granting code execution, not just
configuration access. Only give "administer field validation rule set" to
fully trusted roles.


# DEVELOPER NOTES
-----------------

Validators are plugins, you can program your own validator or extend some of
the existing ones. For more information about the Plugin API see:
https://www.drupal.org/docs/8/api/plugin-api/plugin-api-overview


# MAINTAINERS
-------------

Current maintainers:

* manuel.adan (Manuel Adan) - https://www.drupal.org/u/manueladan

* g089h515r806 (Howard Ge) - https://www.drupal.org/u/g089h515r806

This project has been sponsored by:

* Think in Drupal visit http://www.thinkindrupal.com/ for more information.
* Token and basic conditional support was develped for sigmaxim.com
* Date validation module was sponsored by cgdrupalkwk.
