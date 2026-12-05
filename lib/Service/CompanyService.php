<?php
namespace OCA\Gestion\Service;

use OCA\Gestion\Db\Bdd;
use OCP\AppFramework\Http\DataResponse;
use OCP\ISession;
use OCP\IUserManager;

class CompanyService {
	private Bdd $myDb;
	private $userId;
	private ISession $session;
	private IUserManager $userManager;

	public function __construct(Bdd $myDb, $UserId, ISession $session, IUserManager $userManager) {
		$this->myDb = $myDb;
		$this->userId = $UserId;
		$this->session = $session;
		$this->userManager = $userManager;
	}

	public function getCurrentCompany() {
		$company = $this->session->get('CurrentCompany');
        if (empty($company)) return '';
        if (!$this->userId || !in_array((string)$company, array_map('strval', array_column($this->myDb->getCompaniesList($this->userId), 'id')), true)) throw new \DomainException('Company access denied.');
        return $company;
	}

	public function getCompaniesList() {
		$companiesList = $this->myDb->getCompaniesList($this->userId);

		if (
			!in_array((string)$this->session->get('CurrentCompany'), array_map('strval', array_column($companiesList, 'id')), true)
			&& !empty($companiesList)
		) {
			$this->setCurrentCompany($companiesList[0]['id']);
		}

        if (empty($companiesList)) $this->session->set('CurrentCompany', '');
		return $companiesList;
	}

	public function setCurrentCompany($companyID): void {
		$allowed = array_column($this->myDb->getCompaniesList($this->userId), 'id');
        if (!in_array((string)$companyID, array_map('strval', $allowed), true)) throw new \InvalidArgumentException('Company access denied.');
		$this->session->set('CurrentCompany', $companyID);
	}

	public function createCompany(string $mode = 'global'): int {
		$id = $this->myDb->createCompany($this->userId, $mode);
        $this->setCurrentCompany($id);
        return (int)$id;
	}

    public function saveCompanyTax(int $company, string $id, string $name, string $rate, bool $remove): string {
        if ($company !== (int)$this->getCurrentCompany()) throw new \DomainException('The selected company changed.');
        return $this->myDb->saveCompanyTax($company, (string)$this->userId, $id, $name, $rate, $remove);
    }

    public function setBillingMode(int $company, string $mode, string $tax): void {
        if ($company !== (int)$this->getCurrentCompany()) throw new \DomainException('The selected company changed.');
        $this->myDb->setBillingMode($company, (string)$this->userId, $mode, $tax);
    }

    public function ownsCompany(int $company): bool {
        return $this->userId && in_array($company, array_map('intval', array_column($this->myDb->getCompaniesOwner($this->userId), 'id')), true);
    }

	public function deleteCompany(): DataResponse {
		if ($this->myDb->deleteCompany($this->session->get('CurrentCompany'), $this->userId)) {
			$this->session->set('CurrentCompany', '');
			return new DataResponse("", 200, ['Content-Type' => 'application/json']);
		}

		return new DataResponse([$this->session->get('CurrentCompany'), $this->userId], 401, ['Content-Type' => 'application/json']);
	}

	public function isConfig() {
		return $this->myDb->isConfig($this->session->get('CurrentCompany'), $this->userId);
	}

	public function getShareUsers(): array {
		$shareUsers = [];

		if ($this->session->get('CurrentCompany') != '') {
			foreach ($this->myDb->getUsersShared($this->getCurrentCompany()) as $user) {
				$shareUsers[] = $this->userManager->get($user['id_nextcloud']);
			}
		}

		return $shareUsers;
	}

	public function addShareUser($email): DataResponse {
		$found = false;
		$ownedCompanies = $this->myDb->getCompaniesOwner($this->userId);
		foreach ($ownedCompanies as $company) {
			if ($company['id'] == $this->session->get('CurrentCompany')) {
				$found = true;
			}
		}

		if ($found) {
			$users = $this->userManager->search('');
			foreach ($users as $user) {
				if ($user->getEMailAddress() === $email) {
					$this->myDb->addShareUser($this->session->get('CurrentCompany'), $user->getUID());
					return new DataResponse(['status' => 'success', 'data' => $user->getDisplayName()]);
				}
			}
			return new DataResponse(['status' => 'not found', 'data'=> 'User not found']);
		}

		return new DataResponse(['status' => 'Not owner', 'data'=> 'You are not the owner of this company']);
	}

	public function delShareUser($uid): DataResponse {
		$found = false;
		$ownedCompanies = $this->myDb->getCompaniesOwner($this->userId);
		foreach ($ownedCompanies as $company) {
			if ($company['id'] == $this->session->get('CurrentCompany')) {
				$found = true;
			}
		}

		if ($found) {
			$this->myDb->delShareUser($this->session->get('CurrentCompany'), $uid);
			return new DataResponse(['status' => 'success', 'data' => 'User deleted']);
		}

		return new DataResponse(['status' => 'Not owner', 'data'=> 'You are not the owner of this company'], 401);
	}
}
