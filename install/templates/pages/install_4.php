<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2021 Phoenix Cart

  Released under the GNU General Public License
*/

  $db_server = trim($_POST['DB_SERVER']);
  $db_username = trim($_POST['DB_SERVER_USERNAME']);
  $db_password = trim($_POST['DB_SERVER_PASSWORD']);
  $db_database = trim($_POST['DB_DATABASE']);
  $db = new Database($db_server, $db_username, $db_password, $db_database)
    or die('No database connection');

  if (isset($_POST['CFG_TIME_ZONE'])) {
    $cfg_time_zone = trim($_POST['CFG_TIME_ZONE']);
    if (!in_array($cfg_time_zone, timezone_identifiers_list(), true)) {
      die('Not a valid time zone');
    }

    $time_zone = var_export($cfg_time_zone, true);
  } else {
    $time_zone = 'date_default_timezone_get()';
  }

  $exported = [
    'db' => [
      'server' => var_export($db_server, true),
      'username' => var_export($db_username, true),
      'password' => var_export($db_password, true),
      'database' => var_export($db_database, true),
    ],
    'http' => [],
    'catalog' => [
    ],
    'admin' => [
      'cookie' => [],
    ],
  ];

  installer::configure('STORE_NAME', Text::sanitize($_POST['CFG_STORE_NAME']));
  installer::configure('STORE_OWNER', Text::sanitize($_POST['CFG_STORE_OWNER_NAME']));
  installer::configure('STORE_OWNER_EMAIL_ADDRESS', Text::sanitize($_POST['CFG_STORE_OWNER_EMAIL_ADDRESS']));

  $dir_fs_document_root = rtrim($_POST['DIR_FS_DOCUMENT_ROOT'], '/\\');

  if ( !empty($_POST['CFG_ADMINISTRATOR_USERNAME']) ) {
    $db->query(sprintf(<<<'EOSQL'
INSERT INTO administrators (user_name, user_password) VALUES ('%s', '%s')
 ON DUPLICATE KEY UPDATE user_password = VALUES(user_password)
EOSQL
      , $db->escape(Text::sanitize($_POST['CFG_ADMINISTRATOR_USERNAME'])),
        Password::hash(trim($_POST['CFG_ADMINISTRATOR_PASSWORD']))));
  }


  $writable_directory = "$dir_fs_document_root/includes/work/";
  installer::configure('SESSION_WRITE_DIRECTORY', Text::sanitize($writable_directory));

  if ($handle = opendir($writable_directory)) {
    while (false !== ($filename = readdir($handle))) {
      if ('cache' === pathinfo($filename, PATHINFO_EXTENSION)) {
        @unlink("$writable_directory$filename");
      }
    }

    closedir($handle);
  }

  $http_url = parse_url($_POST['HTTP_WWW_ADDRESS']);
  $http_server = $http_url['scheme'] . '://' . $http_url['host'];
  $http_catalog = $http_url['path'];
  if (!empty($http_url['port'])) {
    $http_server .= ':' . $http_url['port'];
  }
  $exported['http']['server'] = var_export($http_server, true);
  $exported['http']['cookie']['domain'] = var_export($http_url['host'], true);

  if (substr($http_catalog, -1) !== '/') {
    $http_catalog .= '/';
  }
  $exported['catalog']['ws'] = var_export($http_catalog, true);
  $exported['catalog']['fs'] = var_export("$dir_fs_document_root/", true);

  $secure = ('on' === getenv('HTTPS'))
          ? "\n    'secure' => true,"
          : '';

  $admin_folder = 'admin';
  if (!empty($_POST['CFG_ADMIN_DIRECTORY']) && Path::is_writable($dir_fs_document_root) && Path::is_writable("$dir_fs_document_root/admin")) {
    $admin_folder = preg_replace('{[^a-zA-Z0-9]}', '', trim($_POST['CFG_ADMIN_DIRECTORY'])) ?: 'admin';
  }

  $exported['admin']['cookie']['path'] = var_export("$http_catalog$admin_folder", true);
  $exported['admin']['ws'] = var_export("$http_catalog$admin_folder/", true);
  $exported['admin']['fs'] = var_export("$dir_fs_document_root/$admin_folder/", true);

  $sharing_warning = TEXT_SHARING_WARNING;

  $file_contents = <<<"EOPHP"
<?php
  error_reporting(E_ALL);

  const HTTP_SERVER = {$exported['http']['server']};
  const COOKIE_OPTIONS = [
    'lifetime' => 0,
    'domain' => {$exported['http']['cookie']['domain']},
    'path' => {$exported['catalog']['ws']},
    'samesite' => 'Lax',$secure
  ];
  const DIR_WS_CATALOG = {$exported['catalog']['ws']};

  date_default_timezone_set($time_zone);

$sharing_warning
  const DIR_FS_CATALOG = {$exported['catalog']['fs']};

  const DB_SERVER = {$exported['db']['server']};
  const DB_SERVER_USERNAME = {$exported['db']['username']};
  const DB_SERVER_PASSWORD = {$exported['db']['password']};
  const DB_DATABASE = {$exported['db']['database']};

EOPHP;

  Installer::burn("$dir_fs_document_root/includes/configure.php", $file_contents);

  $sharing_warning = TEXT_SHARING_WARNING_ADMIN;

  $file_contents = <<<"EOPHP"
<?php
  error_reporting(E_ALL);

  const HTTP_SERVER = {$exported['http']['server']};
  const COOKIE_OPTIONS = [
    'lifetime' => 0,
    'domain' => {$exported['http']['cookie']['domain']},
    'path' => {$exported['admin']['cookie']['path']},
    'samesite' => 'Lax',$secure
  ];
  const DIR_WS_ADMIN = {$exported['admin']['ws']};

  const HTTP_CATALOG_SERVER = {$exported['http']['server']};
  const DIR_WS_CATALOG = {$exported['catalog']['ws']};

  date_default_timezone_set($time_zone);

  const DIR_FS_CATALOG = {$exported['catalog']['fs']};

  const DIR_FS_DOCUMENT_ROOT = {$exported['catalog']['fs']};
  const DIR_FS_ADMIN = {$exported['admin']['fs']};
  const DIR_FS_BACKUP = DIR_FS_ADMIN . 'backups/';

$sharing_warning
  const DB_SERVER = {$exported['db']['server']};
  const DB_SERVER_USERNAME = {$exported['db']['username']};
  const DB_SERVER_PASSWORD = {$exported['db']['password']};
  const DB_DATABASE = {$exported['db']['database']};

EOPHP;

  Installer::burn("$dir_fs_document_root/admin/includes/configure.php", $file_contents);

  if ($admin_folder !== 'admin') {
    @rename("$dir_fs_document_root/admin", "$dir_fs_document_root/$admin_folder");
  }
?>

<div class="row">
  <div class="col-sm-9">
    <div class="alert alert-info" role="alert">
      <h1><?= TEXT_FINISHED ?></h1>

      <p><?= TEXT_FINISHED_EXPLANATION ?></p>
    </div>
  </div>
  <div class="col-sm-3">
    <div class="card mb-2">
      <ol class="list-group list-group-flush list-group-numbered">
        <li class="list-group-item bg-light text-muted"><?= TEXT_DATABASE_SERVER ?></li>
        <li class="list-group-item bg-light text-muted"><?= TEXT_WEB_SERVER ?></li>
        <li class="list-group-item bg-light text-muted"><?= TEXT_STORE_SETTINGS ?></li>
        <li class="list-group-item active"><?= TEXT_FINISHED ?></li>
      </ol>
      <div class="card-footer">
        <div class="progress">
          <div class="progress-bar progress-bar-info progress-bar-striped" role="progressbar" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" aria-label="<?= sprintf(INSTALLATION_PROGRESS, '100%') ?>" style="width: 100%">100%</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12 col-sm-9">
    <div class="row">
      <div class="col d-grid"><?= new Button(TEXT_ADMIN, 'fas fa-lock me-2', 'btn-info', ['newwindow' => 1], "$http_server$http_catalog$admin_folder/index.php") ?></div>
      <div class="col d-grid"><?= new Button(TEXT_STORE, 'fas fa-shopping-cart me-2', 'btn-success', ['newwindow' => 1], "$http_server{$http_catalog}index.php") ?></div>
      <div class="col d-grid"><?= new Button('<img alt="Phoenix" src="images/icon_phoenix.png" class="me-2">' . TEXT_FORUM, '', 'btn-dark', ['newwindow' => 1], 'https://phoenixcart.org/forum/') ?></div>
    </div>
  </div>

  <div class="col-12 col-sm-3">
    <h3 class="display-4"><?= TEXT_STEP_4 ?></h3>
    
    <div class="card mb-2">
      <div class="card-body">
        <?= TEXT_STEP_4_EXPLANATION ?>
        <p class="d-grid"><?= new Button('<img src="images/icon_phoenix.png" class="me-2">' . TEXT_FORUM, '', 'btn-dark', ['newwindow' => 1], 'https://phoenixcart.org/forum/') ?></p>
      </div>
      <div class="card-footer">
        - <a class="card-link" href="https://phoenixcart.org/forum/" target="_blank" rel="noreferrer"><?= TEXT_TEAM ?></a>
      </div>
    </div>
  </div>
</div>
