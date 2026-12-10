<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCP\IConfig;
use OCP\IDBConnection;

/** Authenticated, instance-bound snapshot of Gestion's tables. Files live in Nextcloud separately. */
final class GlobalBackup {
    private const TABLES = ['configuration', 'client', 'produit', 'devis', 'facture', 'produit_devis', 'conf_share', 'history', 'qonto_delivery', 'bank_link', 'logo_archive'];
    private const BLOCK_SIZE = 1024 * 1024;
    private const MAGIC = "GESTION-BACKUP-1\n";

    public function __construct(private IDBConnection $db, private IConfig $config) {}

    private function key(): string {
        return hash_hkdf('sha256', $this->config->getSystemValueString('secret'), SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES, 'Gestion global backup v1');
    }

    private function layout(): array {
        $schema = $this->db->createSchema();
        $prefix = $this->config->getSystemValueString('dbtableprefix', 'oc_') . 'gestion_';
        $layout = [];
        foreach (self::TABLES as $name) {
            $columns = array_keys($schema->getTable($prefix . $name)->getColumns());
            sort($columns);
            $layout[$name] = $columns;
        }
        return $layout;
    }

    private function beginSnapshot(): void {
        if ($this->db->inTransaction()) {
            $this->db->beginTransaction();
            return;
        }
        $platform = $this->db->getDatabaseProvider();
        if ($platform === IDBConnection::PLATFORM_MYSQL) {
            $this->db->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        }
        $this->db->beginTransaction();
        if ($platform === IDBConnection::PLATFORM_POSTGRES) {
            $this->db->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        }
    }

    /** Bound driver buffering as well as the size of each encrypted batch. */
    private function batches(string $name): \Generator {
        $delivery = $name === 'qonto_delivery';
        $key = $delivery ? 'company' : 'id';
        $last = null;
        do {
            $query = $this->db->getQueryBuilder();
            $query->select('*')->from('gestion_' . $name)->orderBy($key, 'ASC')->setMaxResults(32);
            if ($delivery) $query->addOrderBy('invoice', 'ASC');
            if ($last !== null) {
                $expr = $query->expr();
                $after = $expr->gt($key, $query->createNamedParameter($last[$key]));
                if ($delivery) {
                    $after = $expr->orX($after, $expr->andX(
                        $expr->eq('company', $query->createNamedParameter($last['company'])),
                        $expr->gt('invoice', $query->createNamedParameter($last['invoice']))
                    ));
                }
                $query->where($after);
            }
            $result = $query->executeQuery();
            $rows = $result->fetchAllAssociative();
            $result->closeCursor();
            if ($rows) {
                yield $rows;
                $last = end($rows);
            }
        } while (count($rows) === 32);
    }

    /** @return resource Temporary encrypted download, discarded when the handle is closed. */
    public function export() {
        $file = tmpfile();
        if (!$file) throw new \RuntimeException('Cannot create backup.');
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
        $write = static function (string $bytes) use ($file): void {
            if (fwrite($file, $bytes) !== strlen($bytes)) throw new \RuntimeException('Cannot write backup.');
        };
        $write(self::MAGIC . $header);
        $frame = static function (array $value, int $tag = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_PUSH) use (&$state, $write): void {
            $json = json_encode($value, JSON_THROW_ON_ERROR);
            $length = strlen($json);
            for ($offset = 0; $offset < $length; $offset += self::BLOCK_SIZE) {
                $block = substr($json, $offset, self::BLOCK_SIZE);
                $end = $offset + strlen($block) === $length;
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $block, '',
                    $end ? $tag : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                $write(pack('N', strlen($cipher)));
                $write($cipher);
            }
        };
        $this->beginSnapshot();
        try {
            $frame($this->layout());
            foreach (self::TABLES as $name) {
                foreach ($this->batches($name) as $rows) {
                    $frame([$name, $rows]);
                }
            }
            $frame([], SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        rewind($file);
        return $file;
    }

    /** @param resource $file */
    public function read($file, bool $restore): array {
        $invalid = new \InvalidArgumentException('Invalid, incompatible or incomplete Gestion backup.');
        if (fgets($file, strlen(self::MAGIC) + 1) !== self::MAGIC) throw $invalid;
        $header = fread($file, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) throw $invalid;
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
        $size = fstat($file)['size'];
        $next = static function () use ($file, $size, &$state, $invalid): array {
            $json = '';
            do {
                $length = fread($file, 4);
                if (strlen($length) !== 4) throw $invalid;
                $n = unpack('Nsize', $length)['size'];
                $overhead = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
                if ($n < $overhead || $n > self::BLOCK_SIZE + $overhead || $n > $size - ftell($file)) throw $invalid;
                $block = sodium_crypto_secretstream_xchacha20poly1305_pull($state, fread($file, $n));
                if ($block === false) throw $invalid;
                $json .= $block[0];
            } while ($block[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            return [json_decode($json, true, 64, JSON_THROW_ON_ERROR), $block[1]];
        };
        [$layout, $tag] = $next();
        $current = $this->layout();
        $beforePaymentLinks = $current;
        $beforePaymentLinks['qonto_delivery'] = array_values(array_diff($current['qonto_delivery'], ['payment_link_id', 'payment_link_pending']));
        $version401 = $beforePaymentLinks;
        unset($version401['logo_archive']);
        $version401['devis'] = array_values(array_diff($current['devis'], ['sender_snapshot', 'template_snapshot', 'logo_snapshot']));
        $version401['facture'] = array_values(array_diff($current['facture'], ['sender_profile', 'sender_snapshot', 'template_snapshot', 'logo_snapshot']));
        $beforeBankLinks = $version401;
        unset($beforeBankLinks['bank_link']);
        if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_PUSH
            || !in_array($layout, [$current, $beforePaymentLinks, $version401, $beforeBankLinks], true)) throw $invalid;
        $counts = array_fill_keys(self::TABLES, 0);
        if ($restore) $this->beginSnapshot();
        try {
            if ($restore) {
                if ($this->db->getDatabaseProvider() === IDBConnection::PLATFORM_POSTGRES) {
                    foreach (self::TABLES as $name) $this->db->executeStatement('LOCK TABLE *PREFIX*gestion_' . $name . ' IN EXCLUSIVE MODE');
                }
                foreach (array_reverse(self::TABLES) as $name) {
                    $this->db->executeStatement('DELETE FROM *PREFIX*gestion_' . $name);
                }
            }
            while (true) {
                [$body, $tag] = $next();
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    if ($body !== [] || ftell($file) !== $size) throw $invalid;
                    break;
                }
                [$name, $rows] = $body;
                if (!isset($layout[$name])) throw $invalid;
                $counts[$name] += count($rows);
                if ($restore) {
                    foreach ($rows as $row) {
                        $query = $this->db->getQueryBuilder();
                        $query->insert('gestion_' . $name);
                        foreach ($layout[$name] as $col) $query->setValue($col, $query->createNamedParameter($row[$col]));
                        $query->executeStatement();
                    }
                }
            }
            if ($restore) {
                if ($this->db->getDatabaseProvider() === IDBConnection::PLATFORM_POSTGRES) {
                    foreach (self::TABLES as $name) {
                        if ($counts[$name] && in_array('id', $layout[$name], true)) {
                            $table = '*PREFIX*gestion_' . $name;
                            $this->db->executeQuery("SELECT setval(pg_get_serial_sequence('$table', 'id'), GREATEST(MAX(id), nextval(pg_get_serial_sequence('$table', 'id')))) FROM $table")->closeCursor();
                        }
                    }
                }
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($restore) $this->db->rollBack();
            throw $e;
        }
        return $counts;
    }
}
