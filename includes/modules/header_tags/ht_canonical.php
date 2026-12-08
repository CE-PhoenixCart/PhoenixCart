<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2021 Phoenix Cart

  Released under the GNU General Public License
*/

  class ht_canonical extends abstract_executable_module {

    const CONFIG_KEY_BASE = 'MODULE_HEADER_TAGS_CANONICAL_';

    public function __construct() {
      parent::__construct(__FILE__);
    }

    public function build_link() {
      $page = basename(Request::get_page());
      $page_number = (int)($_GET['page'] ?? 0);
      $arguments = [];

      $canonical = $GLOBALS['hooks']->cat('buildLink', ['page' => $page]);

      if (!empty($canonical)) {
        return $canonical;
      }

      switch ($page) {
        case 'index.php':
          if (isset($GLOBALS['cPath']) && !Text::is_empty($GLOBALS['cPath'])
            && ($GLOBALS['current_category_id'] > 0)
            && ($GLOBALS['category_depth'] != 'top'))
          {
            $canonical = Guarantor::ensure_global('category_tree')->find_path($GLOBALS['current_category_id']);
            $arguments = ['cPath' => $canonical];
          } elseif (isset($_GET['manufacturers_id']) && !Text::is_empty($_GET['manufacturers_id'])) {
            $arguments = ['manufacturers_id' => (int)$_GET['manufacturers_id']];
          } else {
            return $GLOBALS['Linker']->build(null, [], false);
          }

          if ($page_number > 1) {
            $arguments['page'] = $page_number;
          }

          return $GLOBALS['Linker']->build('index.php', $arguments, false);

        case 'product_info.php':
          return $GLOBALS['Linker']->build('product_info.php', ['products_id' => (int)$_GET['products_id']], false);

        case 'products_new.php':
        case 'specials.php':
          if ($page_number > 1) {
            $arguments['page'] = $page_number;
          }

          return $GLOBALS['Linker']->build(null, $arguments, false);

        case 'info.php':
          if (isset($_GET['pages_id'])) {
            return $GLOBALS['Linker']->build(null, [
              'pages_id' => (int) $_GET['pages_id']
            ], false);
          }
          // otherwise fall through to
        default:
          return $GLOBALS['Linker']->build(null, [], false);
      }
    }

    public function execute() {
      $canonical = $this->build_link();

      if ($canonical === '__DISABLE__') {
        return;
      }
    
      $GLOBALS['Template']->add_block('<link rel="canonical" href="' . $canonical . '">' . PHP_EOL, $this->group);
    }

    protected function get_parameters() {
      return [
        $this->config_key_base . 'STATUS' => [
          'title' => 'Enable Canonical Module',
          'value' => 'True',
          'desc' => 'Do you want to enable the Canonical module?',
          'set_func' => "Config::select_one(['True', 'False'], ",
        ],
        $this->config_key_base . 'SORT_ORDER' => [
          'title' => 'Sort Order',
          'value' => '0',
          'desc' => 'Sort order of display. Lowest is displayed first.',
        ],
      ];
    }

  }
