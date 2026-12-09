<?php
declare(strict_types=1);

use OCA\Gestion\Db\Bdd;
use OCP\IDBConnection;
use OCP\L10N\IFactory;
use OCP\Server;

// Run in separate PHP processes before and after the real Nextcloud upgrade.
[, $phase, $serverRoot, $snapshot] = $argv;
require $serverRoot . '/lib/base.php';
require $serverRoot . '/apps/gestion/vendor/autoload.php';
OC_App::loadApp('gestion');

try {
    $owner = 'upgrade-test-owner';
    $store = new Bdd(Server::get(IDBConnection::class), Server::get(IFactory::class)->get('gestion'), $owner);
    if ($phase === 'seed') {
        Server::get(\OCP\IUserManager::class)->createUser($owner, bin2hex(random_bytes(24)));
        $store->createCompany($owner);
        $company = (int)$store->getCompaniesOwner($owner)[0]['id'];
        $store->gestion_updateConfiguration('legal_one', 'SIRET : 123 456 789 00012', $company);
        $store->gestion_updateConfiguration('legal_two', 'SIREN : 123 456 789', $company);
        $store->insertDevis($company);
        $quote = (int)json_decode($store->getDevis($company), true, 512, JSON_THROW_ON_ERROR)[0]['id'];
        $invoice = (int)$store->insertFacture($company, $quote)['id'];
        $home = Server::get(\OCP\Files\IRootFolder::class)->getUserFolder($owner);
        $logos = $home->nodeExists('.gestion') ? $home->get('.gestion') : $home->newFolder('.gestion');
        ob_start();
        imagepng(imagecreatetruecolor(80, 40));
        $originalLogo = base64_encode(ob_get_clean());
        $logos->newFile($company . 'logo.png', base64_decode($originalLogo));
        $store->lockDocument('facture', $invoice, $company);
        $history = $store->history($company);
        if (!$history || !file_put_contents($snapshot, json_encode(compact('company', 'quote', 'invoice', 'history', 'originalLogo'), JSON_THROW_ON_ERROR))) {
            throw new RuntimeException('Cannot record the pre-upgrade history.');
        }
    } elseif ($phase === 'verify') {
        $saved = json_decode(file_get_contents($snapshot), true, 512, JSON_THROW_ON_ERROR);
        $company = $saved['company'];
        $config = $store->requireRecord('configuration', $company, $company);
        $invoice = $store->requireRecord('facture', $saved['invoice'], $company);
        if ($config['legal_one'] !== 'SIRET : 123 456 789 00012' || $config['legal_two'] !== 'SIREN : 123 456 789'
            || (int)$invoice['locked'] !== 1 || (int)$invoice['id_devis'] !== $saved['quote']
            || $store->history($company) !== $saved['history']) {
            throw new RuntimeException('Legacy identifiers, invoice lock, quote association or history changed.');
        }
        $digest = $invoice['logo_snapshot'];
        if (!is_string($digest) || $digest === '' || $store->getArchivedCompanyLogos($company, $digest)['main'] !== $saved['originalLogo']) {
            throw new RuntimeException('The upgrade did not archive the original company logo.');
        }
        // A direct change in Nextcloud Files must not alter an old locked invoice or its portable backup.
        Server::get(\OCP\Files\IRootFolder::class)->getUserFolder($owner)->get('.gestion/' . $company . 'logo.png')->delete();
        $portable = \OCA\Gestion\Service\BackupFormat::decode(json_encode($store->exportBackup($owner), JSON_THROW_ON_ERROR));
        $restored = (int)$store->restoreBackup($portable, $owner)[0];
        $restoredInvoice = json_decode($store->getFactures($restored))[0]->id;
        if ($store->requireRecord('facture', $restoredInvoice, $restored)['logo_snapshot'] !== $digest
            || $store->getArchivedCompanyLogos($restored, $digest)['main'] !== $saved['originalLogo']) {
            throw new RuntimeException('Portable restore lost the migrated company logo.');
        }
        try {
            $store->gestion_update('devis', 'comment', 'Editing after upgrade', $saved['quote'], $company);
            throw new RuntimeException('The finalized invoice no longer protects its quote.');
        } catch (DomainException $expected) {
            echo "Legacy company and finalized invoice verified.\n";
        }
    } else {
        throw new InvalidArgumentException('Expected seed or verify.');
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
