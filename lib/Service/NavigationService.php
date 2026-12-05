<?php
namespace OCA\Gestion\Service;

use OCP\IURLGenerator;

class NavigationService {
	private IURLGenerator $urlGenerator;

	public function __construct(IURLGenerator $urlGenerator) {
		$this->urlGenerator = $urlGenerator;
	}

	public function getNavigationLink(): array {
		return [
			"index" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.index"),
			"devis" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.devis"),
			"facture" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.facture"),
			"produit" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.produit"),
			"config" => $this->urlGenerator->linkToRouteAbsolute("gestion.configuration.config"),
			"templates" => $this->urlGenerator->linkToRouteAbsolute("gestion.documentTemplate.index"),
			"isConfig" => $this->urlGenerator->linkToRouteAbsolute("gestion.configuration.isConfig"),
			"electronicInvoices" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.electronicInvoices"),
			"bankStatements" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.bankStatements"),
			"bankTransactions" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.bankTransactions"),
			"statistique" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.statistique"),
			"legalnotice" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.legalnotice"),
			"support" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.support"),
			"releaseNotes" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.releaseNotes"),
			"help" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.help"),
			"billingGuides" => [
				"global" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.billingGuide", ["mode" => "global"]),
				"france" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.billingGuide", ["mode" => "france"]),
				"canada" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.billingGuide", ["mode" => "canada"]),
			],
			"france" => $this->urlGenerator->linkToRouteAbsolute("gestion.view.france"),
		];
	}
}
