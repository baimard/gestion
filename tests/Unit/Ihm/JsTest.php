<?php
namespace OCA\Gestion\Tests\Unit\js;

use Symfony\Component\Panther\PantherTestCase;
use Symfony\Component\Panther\Client;

class JsTest extends PantherTestCase {

    private string $url;
    private string $username;
    private string $password;

    public function setUp(): void {
        $username = getenv('NEXTCLOUD_TEST_USER');
        $password = getenv('NEXTCLOUD_TEST_PASSWORD');
        if (!$username || !$password) {
            $this->markTestSkipped('Set NEXTCLOUD_TEST_USER and NEXTCLOUD_TEST_PASSWORD for a disposable Nextcloud test account.');
        }

        parent::setUp();
        $this->url = rtrim(
            getenv('NEXTCLOUD_BASE_URL') ?: 'http://127.0.0.1:8080',
            '/'
        );
        $this->username = $username;
        $this->password = $password;
    }

    public function testClient(): void {
        $client = Client::createFirefoxClient();
        $client->request('GET', $this->url . '/login');
        $client->waitFor('#user');

        // Authentification
        $form = $client->getCrawler()->filter('form')->form();
        $form['user'] = $this->username;
        $form['password'] = $this->password;
        $client->submit($form);

        $client->waitFor('#header');
        $client->request('GET', $this->url . '/index.php/apps/gestion/config');
        $status = $client->executeAsyncScript(<<<'JS'
const done = arguments[arguments.length - 1];
fetch(OC.generateUrl('/apps/gestion/createCompany'), {
    method: 'PUT', headers: {requesttoken: OC.requestToken},
}).then(response => done(response.status)).catch(() => done(0));
JS);
        self::assertSame(200, $status);
        $client->request('GET', $this->url . '/index.php/apps/gestion');
        $client->waitForVisibility('#client .dt-empty');
        $client->executeScript("document.getElementById('newClient').click()");
        $row = $client->waitForVisibility('#client tbody .deleteItem');
        $id = $row->filter('#client tbody .deleteItem')->attr('data-id');
        self::assertTrue(ctype_digit($id));
        $selector = '#client tbody .deleteItem[data-id="' . $id . '"]';
        $client->getCrawler()->filter($selector)->click();
        $client->getWebDriver()->switchTo()->alert()->accept();
        $client->waitForVisibility('#client .dt-empty');
        self::assertCount(0, $client->getCrawler()->filter($selector));
    }
}
