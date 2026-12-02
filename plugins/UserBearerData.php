<?php

namespace plugins;

use Exception;
use plugins\auth\AnywhereAuthenticator;
use pukoframework\auth\Bearer;
use pukoframework\Request;

/**
 * Trait UserData
 * @package plugins
 */
trait UserBearerData
{

    /**
     * @var array
     */
    public $user = [
        'id' => 0,
        'status_id' => 0,
        'name' => '',
        'username' => '',
        'email' => '',
        'api_key' => '',
    ];

    /**
     * @var array
     */
    public $permissions = [];

    /**
     * UserBearerData constructor.
     * @throws Exception
     */
    public function __construct()
    {
        if (Request::getBearerToken() !== null) {
            $bearer = Bearer::Get(AnywhereAuthenticator::Instance())->GetLoginData();

            $this->user = $bearer['user'];
            $this->permissions = $bearer['permissions'];
        }
    }

    /**
     * Ensure the loaded record exists, is not deleted and belongs to the
     * authenticated user.
     *
     * @param object $record model instance with id, user_id and dflag
     * @throws Exception
     */
    protected function AuthorizeOwner($record)
    {
        $uid = isset($this->user['id']) ? (int)$this->user['id'] : 0;
        if ($uid === 0
            || (int)$record->id === 0
            || (int)$record->dflag === 1
            || (int)$record->user_id !== $uid) {
            http_response_code(403);
            throw new Exception('Forbidden');
        }
    }

}
