<?php

namespace FreePBX\modules\Api\Oauth\Repositories;

use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use FreePBX\modules\Api\Oauth\Entities\ClientEntity;

class ClientRepository implements ClientRepositoryInterface {
	public $api = null;
	public function __construct($api) {
		$this->api = $api;
	}
	public function getClientEntity($clientIdentifier, $grantType = null, $clientSecret = null, $mustValidateSecret = true) {
		$application = $this->api->applications->getByClientId($clientIdentifier);
		if(empty($application)) {
		 	return;
		}
		if (!$this->grantTypeAllowed($application['grant_type'], $grantType)) {
			return;
		}
		$application['redirect_uri'] = 'http://my.example.com/your-redirect-url/';
		$c = new ClientEntity();
		$c->setIdentifier($clientIdentifier);
		$c->setName($application['name']);
		$c->setRedirectUri($application['redirect_uri']);
		// Browser and implicit apps are public clients. The client-credentials
		// grant rejects any client that is not confidential.
		$c->setConfidential(!in_array($application['grant_type'], ['implicit', 'browser'], true));
		return $c;
	}

	public function validateClient($clientIdentifier, $clientSecret, $grantType)
    {
		$application = $this->api->applications->getByClientId($clientIdentifier);
		if (empty($application) || !$this->grantTypeAllowed($application['grant_type'], $grantType)) {
			return false;
		}
        return $this->api->applications->authenticate($clientIdentifier, $clientSecret) === true;
    }

	/**
	 * The requested grant must be the grant registered for the application.
	 * refresh_token is not stored as an application grant type; it belongs to
	 * whichever grant issued the original token. A null grant means the caller
	 * did not supply one (this OAuth library loads the client by id only).
	 */
	private function grantTypeAllowed($registeredGrant, $requestedGrant) {
		if ($requestedGrant === null || $requestedGrant === '' || $requestedGrant === 'refresh_token') {
			return true;
		}
		return $registeredGrant === $requestedGrant;
	}
}
