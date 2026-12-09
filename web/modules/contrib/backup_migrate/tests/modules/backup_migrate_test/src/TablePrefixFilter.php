<?php

declare(strict_types=1);

namespace Drupal\backup_migrate_test;

use Drupal\backup_migrate\Core\Plugin\PluginBase;

/**
 * Excludes all tables from database backups which don't belong to the site.
 *
 * Tests run in a database shared with other tables, e.g. those of tests
 * running in parallel (with another table prefix) or, on GitLab CI, the MySQL
 * system tables. Backing up and restoring these tables fails, so only the
 * tables with the table prefix of the site under test are backed up.
 *
 * @see https://www.drupal.org/project/drupal/issues/3463563
 */
class TablePrefixFilter extends PluginBase {

  /**
   * Constructs a new TablePrefixFilter.
   *
   * @param string $prefix
   *   The table prefix of the site under test.
   */
  public function __construct(
    protected string $prefix,
  ) {
    parent::__construct();
  }

  /**
   * The 'beforeDbTableBackup' plugin op.
   *
   * @param array $table
   *   The table.
   * @param array $params
   *   The parameters.
   *
   * @return array
   *   The table, excluded if it doesn't belong to the site under test.
   */
  public function beforeDbTableBackup(array $table, array $params = []): array {
    if (!str_starts_with($table['name'], $this->prefix)) {
      $table['exclude'] = TRUE;
    }
    return $table;
  }

}
