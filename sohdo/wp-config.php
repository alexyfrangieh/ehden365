<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define('DB_NAME', 'pbcgzjte_WPG6M');

/** Database username */
define('DB_USER', 'pbcgzjte_WPG6M');

/** Database password */
define('DB_PASSWORD', '=.>gCgLkX^}Td6ocg');

/** Database hostname */
define('DB_HOST', 'localhost');

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY', 'a68ea205b92643f648fc7674342496776fe86a7cbac8e5eeca56183dcac487d5');
define('SECURE_AUTH_KEY', '2be6f49eae740103c309e775aaa0b3611afe77ba7e02283179a672050094cdba');
define('LOGGED_IN_KEY', 'fde3ecf2b73fe3bd16e2465fdd8cf7594bc8ba2c8e0857c5d5df3615ac8fe5d9');
define('NONCE_KEY', '8aa42c22845ae82c18ee5db949560e1da5fd62928b0f7d5f80008bbdd96f3a92');
define('AUTH_SALT', '78e55c968ae9281750c49d10eec0bb9d978c97a61d01889b76b3bc0864c25b94');
define('SECURE_AUTH_SALT', '2df4fb7368770c6bb2450fabdff88024e5c6d7173dd16413af33cdb867c577dd');
define('LOGGED_IN_SALT', 'cc62119bce9b87bfe4cf5a6d79ad88e9688b191d7467526c209966f1a681d1d1');
define('NONCE_SALT', 'd2060fa4621693a3478c0c08b1494dfb41b534be1bef3ad1705a564d9c48c14a');

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = '2t5_';
define('WP_CRON_LOCK_TIMEOUT', 120);
define('AUTOSAVE_INTERVAL', 300);
define('WP_POST_REVISIONS', 20);
define('EMPTY_TRASH_DAYS', 7);
define('WP_AUTO_UPDATE_CORE', true);

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
