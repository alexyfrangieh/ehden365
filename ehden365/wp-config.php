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
define('DB_NAME', 'pbcgzjte_WPVOY');

/** Database username */
define('DB_USER', 'pbcgzjte_WPVOY');

/** Database password */
define('DB_PASSWORD', 'QfVP&df{T1#BDpV9D');

/** Database hostname */
define('DB_HOST', 'localhost');

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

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
define('AUTH_KEY', 'a1dcb7242281c0be4ed4723a056ced2582c1fedad32aee666fbfbe99d6572faa');
define('SECURE_AUTH_KEY', '0731300f58d951d81b882889eec9412f1625a097eb7b0d88e938133553b56385');
define('LOGGED_IN_KEY', 'a6de1796ceba47fb722cbabadac09defafb76f79d0b2109988313f4924070cf9');
define('NONCE_KEY', '0da9e6ffb9fecab4d777f0ea55c5acba308f1023f998444e457ce2fd736256ba');
define('AUTH_SALT', '7627640a63b2d3907b8a62d763799cfbe06a863c14fa72ccb88fb2a26074e3fc');
define('SECURE_AUTH_SALT', '30240459ce11216eec762fad529f90f405bbf02e9288ee047706c4135244d78d');
define('LOGGED_IN_SALT', '5ed6ec09f2c50874b51ac1221776676743f1a333a22d5639d401c46e87cce6ab');
define('NONCE_SALT', '3bed0251ce7e9a48c26c5528376d522a0d352fa9c3e9db1df5b920c28d069ecd');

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
$table_prefix = 'fV5_';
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
// Settings modified by hosting provider
define('DISALLOW_FILE_EDIT', true);
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
