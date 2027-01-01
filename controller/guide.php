<?php
/**
 * Anywhere
 *
 * Anywhere is output-as-a-service (OAAS) platform.
 *
 * This content is released under the Apache License Version 2.0, January 2004
 * https://www.apache.org/licenses/LICENSE-2.0
 *
 * Copyright (c) 2016, Didit Velliz
 *
 * @package	velliz/anywhere
 * @author	Didit Velliz
 * @link	https://github.com/velliz/anywhere
 * @since	Version 1.0.0
 *
 */
namespace controller;

use Exception;
use Parsedown;
use pukoframework\Framework;
use pukoframework\middleware\View;

/**
 * Class guide
 * @package controller
 *
 * #Master master.html
 * #Value PageTitle Guide
 */
class guide extends View
{

    /**
     * #Value PageTitle Panduan Penggunaan
     * @throws Exception
     */
    public function main()
    {
        $root = Framework::$factory->getRoot();
        $base = rtrim(Framework::$factory->getBase(), '/');

        $data = [];
        foreach (['mulai', 'pdf', 'mail', 'excel', 'word', 'image', 'qr', 'self-sign', 'convert'] as $topic) {
            $file = sprintf("%s/assets/tutorial/%s.md", $root, $topic);
            if (!file_exists($file)) {
                die("{$topic}.md file not found!");
            }
            //examples show the address of this installation
            $text = str_replace('BASE_URL', $base, file_get_contents($file));
            $data[$topic] = Parsedown::instance()->text($text);
        }

        return $data;
    }

    /**
     * #Value PageTitle Panduan PTE
     */
    public function pte()
    {
    }
}
