<?php

namespace controller\primary;

use DateTime;
use Exception;
use model\primary\statusContracts;
use model\primary\usersContracts;
use plugins\auth\AnywhereAuthenticator;
use plugins\UserBearerData;
use pukoframework\auth\Bearer;
use pukoframework\middleware\Service;
use pukoframework\Request;

/**
 * #Template html false
 */
class users extends Service
{

    use UserBearerData;

    /**
     * ALLOW_REGISTER comes from the environment as a string ("1", "true", "0", ...)
     * @return bool
     */
    private function RegistrationAllowed()
    {
        return filter_var($this->GetAppConstant('ALLOW_REGISTER'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Users may only read or change their own account.
     * @param $id
     * @return \plugins\model\primary\users
     * @throws Exception
     */
    private function OwnAccount($id)
    {
        $uid = (int)$this->user['id'];
        if ($uid === 0 || (string)$id !== (string)$uid) {
            http_response_code(403);
            throw new Exception('Forbidden');
        }
        $users = new \plugins\model\primary\users($uid);
        if ((int)$users->id === 0 || (int)$users->dflag === 1) {
            http_response_code(403);
            throw new Exception('Forbidden');
        }
        return $users;
    }

    /**
     * @throws Exception
     */
    public function create()
    {
        if (!$this->RegistrationAllowed()) {
            throw new Exception($this->say('REGISTRATION_MAINTENANCE'));
        }

        $param = Request::JsonBody();

        //validations: empty check
        if ($param['name'] === '') {
            throw new Exception($this->say('NAME_REQUIRED'));
        }
        if ($param['username'] === '') {
            throw new Exception($this->say('USERNAME_REQUIRED'));
        }
        if ($param['email'] === '') {
            throw new Exception($this->say('EMAIL_REQUIRED'));
        }
        if ($param['password'] === '') {
            throw new Exception($this->say('PASSWORD_REQUIRED'));
        }

        //validations: customize here
        foreach (['name', 'username', 'email', 'password'] as $field) {
            if (!isset($param[$field]) || !is_string($param[$field]) || trim($param[$field]) === '') {
                throw new Exception($this->say(strtoupper($field) . '_REQUIRED'));
            }
        }
        $param['name'] = trim($param['name']);
        $param['username'] = trim($param['username']);
        $param['email'] = trim($param['email']);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $param['username'])) {
            throw new Exception('Username may only contain letters, numbers, dot, dash and underscore (3-64 chars).');
        }
        if (filter_var($param['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception('Invalid email address.');
        }
        if (strlen($param['password']) < 8) {
            throw new Exception('Password must be at least 8 characters.');
        }

        //duplication check
        $username = usersContracts::GetDataSizeWhere([
            'username' => $param['username'],
        ]);
        if ($username > 0) {
            throw new Exception($this->say('USERNAME_EXIST', [$param['username']]));
        }
        $email = usersContracts::GetDataSizeWhere([
            'email' => $param['email'],
        ]);
        if ($email > 0) {
            throw new Exception($this->say('EMAIL_EXIST', [$param['username']]));
        }

        //insert
        $users = new \plugins\model\primary\users();
        $users->created = $this->GetServerDateTime();
        $users->cuid = $this->user['id'];

        $users->name = $param['name'];
        $users->username = $param['username'];
        $users->email = $param['email'];

        $users->api_key = bin2hex(random_bytes(32));
        $users->status_id = 1;

        $users->password = password_hash($param['password'], PASSWORD_DEFAULT);

        $users->save();

        //response
        $data['users'] = [
            'id' => $users->id,
            'status' => statusContracts::GetById($users->status_id),
            'name' => $users->name,
            'username' => $users->username,
            'email' => $users->email,
            'api_key' => $users->api_key,
        ];

        return $data;
    }

    /**
     * @param string $id
     * @return mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function update($id = '')
    {
        if (!$this->RegistrationAllowed()) {
            throw new Exception($this->say('REGISTRATION_MAINTENANCE'));
        }

        $users = $this->OwnAccount($id);

        $param = Request::JsonBody();

        //validations: empty check
        if (!isset($param['name']) || !is_string($param['name']) || trim($param['name']) === '') {
            throw new Exception($this->say('NAME_REQUIRED'));
        }
        if (!isset($param['email']) || !is_string($param['email']) || trim($param['email']) === '') {
            throw new Exception($this->say('EMAIL_REQUIRED'));
        }

        //validations: customize here
        if (filter_var(trim($param['email']), FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception('Invalid email address.');
        }
        if (trim($param['email']) !== $users->email && usersContracts::GetDataSizeWhere(['email' => trim($param['email'])]) > 0) {
            throw new Exception($this->say('EMAIL_EXIST', [$users->username]));
        }

        //update
        $users->modified = $this->GetServerDateTime();
        $users->muid = $this->user['id'];

        $users->name = trim($param['name']);
        $users->email = trim($param['email']);

        $users->modify();

        //response
        $data['users'] = [
            'id' => $users->id,
            'status' => statusContracts::GetById($users->status_id),
            'name' => $users->name,
            'username' => $users->username,
            'email' => $users->email,
            'api_key' => $users->api_key,
        ];

        return $data;
    }

    /**
     * @param string $id
     * @throws Exception
     * #Auth bearer true
     */
    public function delete($id = '')
    {
        if (!$this->RegistrationAllowed()) {
            throw new Exception($this->say('REGISTRATION_MAINTENANCE'));
        }

        $users = $this->OwnAccount($id);
        $users->modified = $this->GetServerDateTime();
        $users->muid = $this->user['id'];

        //delete logic here
        $users->dflag = 1;
        $users->modify();

        return [
            'deleted' => true
        ];
    }

    /**
     * @return array
     * @throws Exception
     * #Auth bearer true
     */
    public function explore()
    {
        $keyword = [];

        //users can only ever see their own account
        $keyword['id'] = $this->user['id'];

        return \model\primary\usersContracts::SearchDataPagination($keyword);
    }

    /**
     * @return mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function search()
    {
        $keyword = [];

        //users can only ever see their own account
        $keyword['id'] = $this->user['id'];

        $data['users'] = \model\primary\usersContracts::SearchData($keyword);
        return $data;
    }

    /**
     * @return array|mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function table()
    {
        $keyword = [];

        //users can only ever see their own account
        $keyword['id'] = $this->user['id'];

        return \model\primary\usersContracts::GetDataTable($keyword);
    }

    /**
     * @param string $id
     * @return mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function read($id = '')
    {
        $users = $this->OwnAccount($id);

        //response
        $data['users'] = [
            'id' => $users->id,
            'status' => statusContracts::GetById($users->status_id),
            'name' => $users->name,
            'username' => $users->username,
            'email' => $users->email,
            'api_key' => $users->api_key,
        ];

        return $data;
    }

    /**
     * @return array
     * @throws Exception
     */
    public function login()
    {
        $param = Request::JsonBody();
        if (!isset($param['username']) || !is_string($param['username']) || $param['username'] === '') {
            throw new Exception($this->say('USERNAME_REQUIRED'));
        }
        if (!isset($param['password']) || !is_string($param['password']) || $param['password'] === '') {
            throw new Exception($this->say('PASSWORD_REQUIRED'));
        }

        //plain password: AnywhereAuthenticator verifies it against the stored hash
        $login = Bearer::Get(AnywhereAuthenticator::Instance())->Login(
            $param['username'],
            $param['password']
        );

        if (!$login) {
            return [
                'status' => 'error',
                'message' => $this->say('LOGIN_FAILED'),
                'data' => []
            ];
        }
        return [
            'status' => 'success',
            'message' => $this->say('LOGIN_SUCCESS'),
            'data' => [
                'bearer' => $login,
            ]
        ];
    }

    /**
     * @return array
     * @throws Exception
     * #Auth bearer true
     */
    public function data()
    {
        $data = Bearer::Get(AnywhereAuthenticator::Instance())->GetLoginData();

        return [
            'status' => 'success',
            'message' => 'Login valid',
            'data' => $data
        ];
    }

    /**
     * Numbers for the dashboard overview: templates and API calls of the last 30 days.
     * @return array
     * @throws Exception
     * #Auth bearer true
     */
    public function overview()
    {
        $uid = (int)$this->user['id'];
        $services = ['pdf', 'excel', 'word', 'mail', 'images'];

        $totals = ['digital_signs' => 0];
        foreach ($services as $service) {
            $totals[$service] = 0;
            $totals["log_{$service}"] = 0;
        }
        $recent = array_fill_keys($services, 0);
        foreach (usersContracts::CountRecords($uid) as $row) {
            $totals[$row['name']] = (int)$row['total'];
        }

        //30 days up to today, and the 30 days before that to compare with
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $days[$date] = ['date' => $date] + array_fill_keys($services, 0);
        }
        $previous = 0;
        foreach (usersContracts::CountDailyRenders($uid, date('Y-m-d', strtotime('-59 days'))) as $row) {
            if (isset($days[$row['day']])) {
                $days[$row['day']][$row['name']] = (int)$row['total'];
                $recent[$row['name']] += (int)$row['total'];
            } else if ($row['day'] < key($days)) {
                $previous += (int)$row['total'];
            }
        }

        return [
            'overview' => [
                'totals' => $totals,
                'recent' => $recent,
                'previous' => $previous,
                'days' => array_values($days)
            ]
        ];
    }

}
