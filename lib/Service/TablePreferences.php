<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCP\IConfig;

final class TablePreferences {
    private const TABLES = ['client', 'devis', 'facture', 'produit', 'Statistical', 'shareUsersTable', 'suppliers', 'issued', 'invoiceComparison', 'invoiceDifferences', 'transactions', 'statements', 'invoiceLines', 'invoiceTaxTotals', 'quoteLines', 'quoteTaxTotals'];
    public function __construct(private IConfig $config, private $UserId) {}

    private function prefix(int $company, string $mode): string {
        return "tables.$company.$mode.";
    }

    public function read(int $company, string $mode, bool $bank): array {
        if (!$this->UserId || !$company) return [];
        $result = [];
        $prefix = $this->prefix($company, $mode);
        foreach ($this->config->getUserKeys($this->UserId, 'gestion') as $key) {
            if (!str_starts_with($key, $prefix)) continue;
            $name = substr($key, strlen($prefix));
            if (!in_array($name, self::TABLES, true) || (!$bank && in_array($name, ['transactions', 'statements'], true))) continue;
            $value = json_decode($this->config->getUserValue($this->UserId, 'gestion', $key), true);
            if (is_array($value)) $result[$name] = $value;
        }
        return $result;
    }

    public function save(int $company, string $mode, string $name, array $state): void {
        if (!$this->UserId || !in_array($name, self::TABLES, true)) throw new \InvalidArgumentException();
        $order = $state['order'] ?? [];
        if (!is_array($order) || count($order) > 16) throw new \InvalidArgumentException();
        foreach ($order as $sort) {
            if (!is_array($sort) || !is_int($sort[0] ?? null) || $sort[0] < 0 || $sort[0] > 15 || !in_array($sort[1] ?? null, ['asc','desc'], true) || count($sort) !== 2) throw new \InvalidArgumentException();
        }
        $clean = ['order' => array_values($order)];
        if (isset($state['search'])) {
            if (!is_string($state['search']) || mb_strlen($state['search']) > 1024) throw new \InvalidArgumentException();
            $clean['search'] = $state['search'];
        }
        if (in_array($state['length'] ?? null, [100, 300, 500, -1], true)) $clean['length'] = $state['length'];
        if (in_array($name, ['transactions', 'statements', 'invoiceComparison'], true)) {
            if (isset($state['month']) && is_string($state['month']) && ($state['month'] === 'current' || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $state['month']))) $clean['month'] = $state['month'];
        }
        if (in_array($name, ['transactions', 'statements'], true)) {
            if (isset($state['account']) && is_string($state['account']) && strlen($state['account']) <= 64) $clean['account'] = $state['account'];
        }
        if ($name === 'transactions' && in_array($state['status'] ?? null, ['all','completed','pending','declined','reversed'], true)) $clean['status'] = $state['status'];
        $this->config->setUserValue($this->UserId, 'gestion', $this->prefix($company, $mode) . $name, json_encode($clean, JSON_THROW_ON_ERROR));
    }
}
