<?php

namespace controller;

use Exception;
use model\primary\digital_sign_usersContracts;
use model\primary\digital_signsContracts;
use plugins\model\primary\digital_sign_users;
use pukoframework\middleware\View;

/**
 * #Master master.html
 * #Value title Signing Users
 */
class digitalsigns extends View
{

    /**
     * @return array
     * #Value PageTitle Digital sign user
     * @throws Exception
     */
    public function users($id_digitalsign_users = '')
    {
        $dsu = new digital_sign_users($id_digitalsign_users);
        $data['email'] = $dsu->email;

        $data['id_digitalsign_users'] = $id_digitalsign_users;

        return $data;
    }

    /**
     * #Master master-codes.html
     * @return array
     * #Value PageTitle Digital sign user
     * @throws Exception
     */
    public function timeline($id_digitalsign_users = '')
    {
        $dsu = new digital_sign_users($id_digitalsign_users);
        $data['email'] = $dsu->email;

        $data['id_digitalsign_users'] = $id_digitalsign_users;

        return $data;
    }

    /**
     * Public page opened from the QR code on a signed document.
     * @param string $hash
     * @return array
     * @throws Exception
     * #Value PageTitle Verifikasi Tanda Tangan
     */
    public function verify(string $hash = '')
    {
        $data = ['Valid' => [], 'Invalid' => []];

        $signing = digital_signsContracts::SearchData([
            'digital_sign_hash' => $hash
        ]);
        if (sizeof($signing) === 0) {
            $data['Invalid'][] = $this->EscapeHtml([
                'Hash' => $hash,
                'Message' => $this->say('INVALID_DIGITAL_SIGNATURE')
            ]);
            return $data;
        }

        $item = end($signing);
        $signer = digital_sign_usersContracts::SearchData([
            'email' => $item['email']
        ]);
        //the signer may have been removed after signing: the email on the signature remains
        $user = sizeof($signer) > 0 ? end($signer) : [
            'name' => '',
            'address' => '',
            'phone' => '',
            'email' => $item['email']
        ];

        $data['Valid'][] = $this->EscapeHtml([
            'Hash' => $hash,
            'Created' => $this->FormatDate($item['created']),
            'DocumentName' => $item['document_name'],
            'Location' => $item['location'],
            'Reason' => $item['reason'],
            'Name' => $user['name'],
            'Address' => $user['address'],
            'Phone' => $user['phone'],
            'Email' => $user['email']
        ]);

        return $data;
    }

    /**
     * PTE prints values as is, and these are typed by users.
     * @param array $values
     * @return array
     */
    private function EscapeHtml($values)
    {
        return array_map(function ($value) {
            return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }, $values);
    }

    /**
     * @param string $datetime
     * @return string example: 5 Maret 2026, 14.05
     */
    private function FormatDate($datetime)
    {
        $time = strtotime((string)$datetime);
        if ($time === false) {
            return (string)$datetime;
        }
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
            'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return date('j ', $time) . $months[date('n', $time) - 1] . date(' Y, H.i', $time);
    }

}
