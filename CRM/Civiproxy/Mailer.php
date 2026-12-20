<?php
/*-------------------------------------------------------+
| CiviProxy                                              |
| Copyright (C) 2015-2021 SYSTOPIA                       |
| Author: B. Endres (endres -at- systopia.de)            |
| http://www.systopia.de/                                |
+--------------------------------------------------------+
| License: AGPLv3, see /LICENSE                          |
+--------------------------------------------------------*/

declare(strict_types = 1);

/**
 * Wrapper for CiviCRM Mailer
 */
class CRM_Civiproxy_Mailer {

  /**
   * this is the orginal, wrapped mailer
   */
  protected $mailer = NULL;
  /**
   * @var Mail Driver
   */
  protected $driver = NULL;

  /**
   * @var array Mail Params, currently not used
   */
  protected $params = [];

  /**
   * construct this mailer wrapping another one
   */
  public function __construct($mailer, $driver, $params) {
    $this->mailer = $mailer;
    $this->driver = $driver;
    $this->params = $params;
  }

  /**
   * Send an email via the wrapped mailer,
   *  mending the URLs contained
   */
  public function send($recipients, $headers, $body) {
    foreach ($headers as &$header) {
      CRM_Civiproxy_Mailer::mendURLs($header);
    }
    CRM_Civiproxy_Mailer::mendURLs($body);
    return $this->mailer->send($recipients, $headers, $body);
  }

  /**
   * This function will manipulate the URLs in Emails, so they point
   *  to the correct proxy addresses
   */
  public static function mendURLs(&$value) {
    // check if the proxy is enabled
    /** @var bool $enabled */
    $enabled = Civi::settings()->get('proxy_enabled') ?? FALSE;
    if (!$enabled) {
      return;
    }

    $mosaico = CRM_Civiproxy_Mosaico::singleton();

    // get the URLs
    $config      = CRM_Core_Config::singleton();
    $system_base = $config->userFrameworkBaseURL;
    $proxy_base  = Civi::settings()->get('proxy_url');

    // General external functions
    $value = preg_replace(
      "#{$system_base}civicrm/mailing/url#i",
      $proxy_base . '/url.php',
      $value
    );
    $value = preg_replace(
      "#{$system_base}sites/all/modules/civicrm/extern/url.php#i",
      $proxy_base . '/url.php',
      $value
    );
    $value = preg_replace(
      "#{$system_base}civicrm/mailing/open#i",
      $proxy_base . '/open.php',
      $value
    );
    $value = preg_replace(
      "#{$system_base}sites/all/modules/civicrm/extern/open.php#i",
      $proxy_base . '/open.php',
      $value
    );
    $value = preg_replace(
      "#{$system_base}sites/default/files/civicrm/persist/#i",
      $proxy_base . '/file.php?id=',
      $value
    );
    $value = preg_replace(
      "#{$system_base}wp-content/uploads/civicrm/persist/contribute/images/uploads/static/#i",
      $proxy_base . '/file.php?id=',
      $value
    );
    $value = preg_replace(
      '#' . \Civi::paths()->getUrl('[civicrm.files]/', 'absolute') . '#i',
      $proxy_base . '/file.php?id=',
      $value
    );
    $value = preg_replace(
      "#{$system_base}civicrm/mosaico/img\?src=#i",
      $proxy_base . '/mosaico.php?id=',
      $value
    );
    $value = preg_replace(
      "#{$system_base}civicrm/mosaico/img/\?src=#i",
      $proxy_base . '/mosaico.php?id=',
      $value
    );
    if ($mosaico->isMosaicoInstalled()) {
      $value = preg_replace_callback(
        "#({$mosaico->getMosaicoExtensionUrl()}/packages/mosaico/templates/)(\S*)([\"'])#i",
        function($matches) use ($proxy_base) {
          return $proxy_base . '/mosaico.php?template_url=' . urlencode($matches[2]) . $matches[3];
        },
        $value
      );
    }

    // Mailing related functions
    $value = preg_replace("#{$system_base}civicrm/mailing/view#i", $proxy_base . '/mailing/mail.php', $value);
    /** @var string $custom_mailing_base */
    $custom_mailing_base = Civi::settings()->get('custom_mailing_base') ?? '';
    $other_mailing_functions = ['subscribe', 'confirm', 'unsubscribe', 'resubscribe', 'optout'];
    foreach ($other_mailing_functions as $function) {
      if ('' === $custom_mailing_base) {
        $new_url = "{$proxy_base}/mailing/{$function}.php";
      }
      else {
        $new_url = "{$custom_mailing_base}/{$function}.php";
      }
      $value = preg_replace("#{$system_base}civicrm/mailing/{$function}#i", $new_url, $value);
    }
  }

  /**
   * @return Mail|null
   */
  public function getDriver() {
    return $this->driver;
  }

}
