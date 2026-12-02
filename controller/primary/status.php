<?php

namespace controller\primary;

use DateTime;
use Exception;
use plugins\UserBearerData;
use pukoframework\middleware\Service;
use pukoframework\Request;

/**
 * #Template html false
 */
class status extends Service
{

    use UserBearerData;

    /**
     * @throws Exception
     * #Auth bearer true
     */
    public function create()
    {
        //status rows are plan tiers (limitations); never writable through the API
        throw new Exception('Status records are managed by the administrator in the database.');

        $param = Request::JsonBody();

        //validations: empty check
        if ($param['status'] === '') {
            throw new Exception($this->say('STATUS_REQUIRED'));
        }
        if ($param['description'] === '') {
            throw new Exception($this->say('DESCRIPTION_REQUIRED'));
        }
        if ($param['limitations'] === '') {
            throw new Exception($this->say('LIMITATIONS_REQUIRED'));
        }

        //validations: customize here

        //insert
        $status = new \plugins\model\primary\status();
        $status->created = $this->GetServerDateTime();
        $status->cuid = $this->user['id'];

        $status->status = trim($param['status']);
        $status->description = trim($param['description']);
        $status->limitations = $param['limitations'];

        $status->save();

        //response
        $data['status'] = [
            'id' => $status->id,
            'status' => $status->status,
            'description' => $status->description,
            'limitations' => $status->limitations,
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
        throw new Exception('Status records are managed by the administrator in the database.');

        $param = Request::JsonBody();

        //validations: empty check
        if ($param['status'] === '') {
            throw new Exception($this->say('STATUS_REQUIRED'));
        }
        if ($param['description'] === '') {
            throw new Exception($this->say('DESCRIPTION_REQUIRED'));
        }
        if ($param['limitations'] === '') {
            throw new Exception($this->say('LIMITATIONS_REQUIRED'));
        }


        //validations: customize here

        //update
        $status = new \plugins\model\primary\status($id);
        $status->modified = $this->GetServerDateTime();
        $status->muid = $this->user['id'];

        $status->status = trim($param['status']);
        $status->description = trim($param['description']);
        $status->limitations = $param['limitations'];

        $status->modify();

        //response
        $data['status'] = [
            'id' => $status->id,
            'status' => $status->status,
            'description' => $status->description,
            'limitations' => $status->limitations,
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
        throw new Exception('Status records are managed by the administrator in the database.');

        $status = new \plugins\model\primary\status($id);
        $status->modified = $this->GetServerDateTime();
        $status->muid = $this->user['id'];

        //delete logic here
        $status->dflag = 1;
        $status->modify();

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

        //status rows are global plan tiers, no per-user filter

        return \model\primary\statusContracts::SearchDataPagination($keyword);
    }

    /**
     * @return mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function search()
    {
        $keyword = [];

        //status rows are global plan tiers, no per-user filter

        $data['status'] = \model\primary\statusContracts::SearchData($keyword);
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

        //status rows are global plan tiers, no per-user filter

        return \model\primary\statusContracts::GetDataTable($keyword);
    }

    /**
     * @param string $id
     * @return mixed
     * @throws Exception
     * #Auth bearer true
     */
    public function read($id = '')
    {
        $status = new \plugins\model\primary\status($id);

        //response
        $data['status'] = [
            'id' => $status->id,
            'status' => $status->status,
            'description' => $status->description,
            'limitations' => $status->limitations,
        ];

        return $data;
    }

}
