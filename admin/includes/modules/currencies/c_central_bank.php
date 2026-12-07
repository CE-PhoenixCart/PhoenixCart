<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2021 Phoenix Cart

  Released under the GNU General Public License
*/

  class c_central_bank extends abstract_module {

    const CONFIG_KEY_BASE = 'MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_';

    const URL = 'https://allratestoday.com/api/open/central-bank/';

    public static function execute() {
      $bank = strtolower(preg_replace('{[^a-z0-9_-]}i', '', MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_CODE));
      $table = ('' === $bank) ? null : json_decode((string)static::fetch(static::URL . $bank), true);

      if (empty($table['rates']) || !is_array($table['rates'])) {
        $GLOBALS['messageStack']->add_session(sprintf(MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_ERROR, $bank), 'error');
        return;
      }

      // Rows are "1 base = value quote". The home currency is the code on every row.
      $counts = [];
      foreach ($table['rates'] as $row) {
        foreach (['base', 'quote'] as $side) {
          $code = $row[$side] ?? '';
          $counts[$code] = ($counts[$code] ?? 0) + 1;
        }
      }
      arsort($counts);
      $home = key($counts);

      // Units of each currency per one unit of the home currency. Middle rate first, else the mean of buy and sell.
      $mid = [];
      $buy_sell = [];
      foreach ($table['rates'] as $row) {
        $value = (float)($row['value'] ?? 0);
        if ($value <= 0) {
          continue;
        }

        if ($home === ($row['quote'] ?? null) && $home !== $row['base']) {
          $code = $row['base'];
          $per_home = 1 / $value;
        } elseif ($home === ($row['base'] ?? null) && $home !== $row['quote']) {
          $code = $row['quote'];
          $per_home = $value;
        } else {
          continue;
        }

        $type = strtolower($row['type'] ?? '');
        if (in_array($type, ['reference', 'middle', 'mid', 'official'])) {
          $mid[$code] = $mid[$code] ?? $per_home;
        } elseif (in_array($type, ['buy', 'sell'])) {
          $buy_sell[$code][$type] = $per_home;
        }
      }

      $rates = $mid;
      foreach ($buy_sell as $code => $pair) {
        if (!isset($rates[$code]) && isset($pair['buy'], $pair['sell'])) {
          $rates[$code] = ($pair['buy'] + $pair['sell']) / 2;
        }
      }
      $rates[$home] = 1.0;

      $from = DEFAULT_CURRENCY;
      if (!isset($rates[$from])) {
        $GLOBALS['messageStack']->add_session(sprintf(MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_NOT_LISTED, $from, $bank), 'error');
        return;
      }

      $currency_query = $GLOBALS['db']->query("SELECT code FROM currencies");
      while ($currency = $currency_query->fetch_assoc()) {
        $k = $currency['code'];
        if (!isset($rates[$k])) {
          continue;
        }

        $rate = Text::input($rates[$k] / $rates[$from]);
        $GLOBALS['db']->query("UPDATE currencies SET value = '" . $GLOBALS['db']->escape($rate) . "', last_updated = NOW() WHERE code = '" . $GLOBALS['db']->escape($k) . "'");

        $GLOBALS['messageStack']->add_session(sprintf(MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_CURRENCIES_UPDATED, $k, $bank), 'success');
      }
    }

    protected static function fetch($url) {
      if (ini_get('allow_url_fopen')) {
        return @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10]]));
      }

      return Web::load($url);
    }

    protected function get_parameters() {
      return [
        'MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_STATUS' => [
          'title' => 'Enable Central Bank Module',
          'value' => 'True',
          'desc' => 'Do you want to install this Currency Conversion Module?',
          'set_func' => "Config::select_one(['True', 'False'], ",
        ],
        'MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_CODE' => [
          'title' => 'Central Bank',
          'value' => 'boe',
          'desc' => 'Code of the central bank whose official rates to use, for example boe (Bank of England), rbi (Reserve Bank of India), cbn (Central Bank of Nigeria) or sama (Saudi Central Bank).',
        ],
        'MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_SORT_ORDER' => [
          'title' => 'Sort Order',
          'value' => '0',
          'desc' => 'Sort order of display. Lowest is displayed first.',
        ],
      ];
    }

  }
