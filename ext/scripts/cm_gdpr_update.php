<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2024 Phoenix Cart

  Released under the GNU General Public License
*/

  chdir('../../');
  require 'includes/application_top.php';

  if (
    (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest')
    || !isset($_SESSION['gdpr_csrf_token'], $_SERVER['HTTP_X_CSRF_TOKEN'])
    || !hash_equals($_SESSION['gdpr_csrf_token'], $_SERVER['HTTP_X_CSRF_TOKEN'])
  ) {
    http_response_code(403);
    die(':-\\');
  }

  if (isset($_SESSION['customer_id'])) {
    $cID = (int)$_SESSION['customer_id'];

    if (isset($_POST['do'])) {
      switch($_POST['do']) {
        case 'review':
          $flag = (int)($_POST['review_id'] ?? 0);
          $anon = Text::input($_POST['anon'] ?? '--');
          if (isset($_POST['action'])) {
            switch($_POST['action']) {
              case 'delete':
              $db->query("DELETE FROM reviews_description WHERE reviews_id = '" . $flag . "' AND reviews_id IN (SELECT reviews_id FROM reviews WHERE customers_id = '" . $cID . "' AND reviews_id = '" . $flag . "')");
              $db->query("DELETE FROM reviews WHERE customers_id = '" . $cID . "' AND reviews_id = '" . $flag . "'");
              break;
              case 'anonymize':
              $db->query(sprintf(<<<'EOSQL'
UPDATE reviews SET is_anon = 'y', last_modified = NOW(), customers_name = '%s' WHERE customers_id = %d AND reviews_id = %d 
EOSQL
              , $db->escape($anon), $cID, $flag));
              break;
            }
          }
          break;
        case 'testimonial':
          $flag = (int)($_POST['testimonial_id'] ?? 0);
          $anon = Text::input($_POST['anon'] ?? '--');
          if (isset($_POST['action'])) {
            switch($_POST['action']) {
              case 'delete':
              $db->query("DELETE FROM testimonials_description WHERE testimonials_id = '" . $flag . "' AND testimonials_id IN (SELECT testimonials_id FROM testimonials WHERE customers_id = '" . $cID . "' AND testimonials_id = '" . $flag . "')");
              $db->query("DELETE FROM testimonials WHERE customers_id = '" . $cID . "' AND testimonials_id = '" . $flag . "'");
              break;
              case 'anonymize':
              $db->query(sprintf(<<<'EOSQL'
UPDATE testimonials SET is_anon = 'y', last_modified = NOW(), customers_name = '%s' WHERE customers_id = %d AND testimonials_id = %d
EOSQL
              , $db->escape($anon), $cID, $flag));
              break;
            }
          }
          break;
        case 'notification':
          $flag = (int)($_POST['notification_id'] ?? 0);
          $db->query("DELETE FROM products_notifications WHERE customers_id = '" . $cID . "' AND products_id = '" . $flag . "'");
          break;
        case 'ip':
          $flag = Text::input($_POST['ip_id'] ?? 'ip');
          $db->query("UPDATE action_recorder SET identifier = '::anonymized::' WHERE identifier = '" . $db->escape($flag) . "' AND user_id = " . (int)$cID);
          break;
        case 'cookies':
          $_cookie_sess = $_POST['cookie'] ?? '';
          
          if (is_string($_cookie_sess) && ($_cookie_sess !== '') && ($_cookie_sess !== session_name()) && preg_match('/^[A-Za-z0-9_.-]+$/', $_cookie_sess)) {
            setcookie($_cookie_sess, '', time()-86400, '/');
            unset($_COOKIE[$_cookie_sess]);
          }
        break;
      }
    
      if (in_array($_POST['do'], ['review', 'testimonial', 'notification', 'ip', 'cookies'], true)) {
        error_log(sprintf(
          'cm_gdpr_update: customer=%d do=%s action=%s',
          $cID,
          $_POST['do'],
          isset($_POST['action']) ? preg_replace('/[^a-z]/', '', strtolower((string)$_POST['action'])) : '-'
        ));
      }
    }
  }

  echo '';
