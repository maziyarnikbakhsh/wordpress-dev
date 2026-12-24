<?php
/**
 * Runs after the plugin was deleted once with its normal settings: the data must still be there. Then it turns on
 * "delete all data"; check_plugin.mjs deletes the plugin again and fails if options, tables or cron events are left.
 *
 * @package __NS__
 */

check( 'uninstall: data kept by default', false !== get_option( '__PREFIX___db_version' ) );
update_option( '__PREFIX___settings', array( 'delete_data' => true ) );
