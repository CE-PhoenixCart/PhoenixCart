<?php
/*
  $Id$

  CE Phoenix, E-Commerce made Easy
  https://phoenixcart.org

  Copyright (c) 2021 Phoenix Cart

  Released under the GNU General Public License
*/

const MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_TITLE = 'Central Bank';
const MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_DESCRIPTION = 'Update Currencies from the official rate table of one central bank.<div class=\'alert alert-warning\'>Uses data from https://allratestoday.com/api/open/central-bank/{code}, one request per update. Set the bank code in the module settings. Useful when your default currency is not one the ECB publishes (for example NGN, SAR, KES or PKR). Only the currencies in that bank\'s table are updated.</div>';

const MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_CURRENCIES_UPDATED = 'The exchange rate for %s was updated successfully via central bank %s.';
const MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_ERROR = 'Could not load the rate table for central bank "%s". Check the bank code in the module settings.';
const MODULE_ADMIN_CURRENCIES_CENTRAL_BANK_NOT_LISTED = 'The default currency %s is not in the rate table of central bank %s.';
