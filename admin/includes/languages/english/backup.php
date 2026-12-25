<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2022 Phoenix Cart

  Released under the GNU General Public License
*/

const HEADING_TITLE = 'Database Backup Manager';

const TEXT_INFO_BACKUP_REMOVED = <<<'EOT'
<div class="alert alert-warning" role="alert">
  <h5 class="alert-heading">
    <i class="fas fa-exclamation-triangle text-danger me-2"></i>Deprecated
  </h5>
  <p>The built-in backup and restore tool is deprecated as of <strong>v1.0.9.9</strong>.</p>
  <hr>
  <p>Storing database dumps inside your shop increases security exposure, and PHP-based SQL exports are less reliable than native database tools.</p>
  <p><strong>If you have recently upgraded to v1.0.9.9, you may have DB backups stored at %s<br>You should download them to a safe place, then delete them from your shop.</strong></p>
  <p class="mb-0">Please consult your hosting provider's help pages or control panel (e.g., phpMyAdmin, cPanel, or Plesk) to make a manual backup or schedule regular automated backups.</p>
</div>
EOT;

const GET_HELP_LINK = 'https://phoenixcart.org/phoenixcartwiki/index.php?title=Database_Backup';
