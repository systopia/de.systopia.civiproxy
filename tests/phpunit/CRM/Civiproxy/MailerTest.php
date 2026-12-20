<?php
declare(strict_types = 1);

use Civi\Test;
use Civi\Test\CiviEnvBuilder;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers CRM_Civiproxy_Mailer
 *
 * @group headless
 */
final class CRM_Civiproxy_MailerTest extends TestCase implements HeadlessInterface, TransactionalInterface {

  public function setUpHeadless(): CiviEnvBuilder {
    return Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  public function testSendReturnsSuccess(): void {
    static::assertTrue($this->sendWithResult(TRUE));
  }

  public function testSendReturnsError(): void {
    $error = new PEAR_Error('Connection refused');

    static::assertSame($error, $this->sendWithResult($error));
  }

  /**
   * @param bool|\PEAR_Error $result
   *   What the wrapped mailer returns.
   *
   * @return mixed
   */
  private function sendWithResult($result) {
    $wrapped = $this->createMock(Mail::class);
    $wrapped->method('send')->willReturn($result);
    $mailer = new CRM_Civiproxy_Mailer($wrapped, 'smtp', []);

    return $mailer->send(['to@example.org'], ['Subject' => 'Test'], 'Test');
  }

}
