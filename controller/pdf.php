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
 * @package    velliz/anywhere
 * @author    Didit Velliz
 * @link    https://github.com/velliz/anywhere
 * @since    Version 1.0.0
 *
 */

namespace controller;

use Exception;
use model\primary\log_pdfContracts;
use model\primary\pdfContracts;
use Dompdf\Options;
use Dompdf\Dompdf;
use plugins\controller\AnywhereView;
use plugins\model\primary\log_pdf;
use pte\Pte;
use pukoframework\Response;

/**
 * Class pdf
 * @package controller
 *
 * #ClearOutput false
 * #Master master.html
 * #Value PageTitle PDF Templates
 */
class pdf extends AnywhereView
{

    private $outputmode;
    private $paper;
    private $orientation;
    private $html;
    private $css;
    private $reportname;
    private $requesttype;
    private $requesturl;
    private $requestsample;
    private $cssexternal;

    /**
     * @var Dompdf
     */
    private $dompdf;

    private $head = "<!DOCTYPE html PUBLIC '-//W3C//DTD HTML 4.01 Transitional//EN' 'http://www.w3.org/TR/html4/loose.dtd'><html lang='en'><head><meta http-equiv='Content-Type' content='text/html; charset=UTF-8'/></head><body><style type='text/css'>";
    private $middle = "</style>";
    private $php_head = "<script type='text/php'>";
    private $php_tail = "</script>";
    private $tail = "</body></html>";

    /**
     * Owner php_script support (per-page letterheads, page numbers) is opt-in:
     * set PDF_PHP_SCRIPT=true in .env to enable it.
     * @return bool
     */
    private static function PhpScriptEnabled()
    {
        return \plugins\SafeFetch::EnvFlag('PDF_PHP_SCRIPT');
    }

    /**
     * Dompdf evaluates <script type="text/php"> nodes. The merged template
     * contains untrusted data (posted jsondata, fetched URLs, template HTML),
     * so every script tag is stripped from it first. Only afterwards is the
     * owner's stored php_script injected, and only when enabled.
     *
     * @param string $template rendered html (template + data)
     * @param string|null $script stored php_script of the template owner
     * @param mixed $data template data; fills {!key} inside the script's string literals
     * @return string
     */
    private function SecureTemplate($template, $script, $data = [])
    {
        do {
            $previous = $template;
            $template = preg_replace('#<\s*/?\s*script\b[^>]*>#i', '', $template);
        } while ($template !== $previous && $template !== null);

        if ($template === null) {
            throw new Exception('Template could not be processed.');
        }

        if (!self::PhpScriptEnabled() || !is_string($script) || trim($script) === '') {
            return $template;
        }

        $script = \plugins\PteScript::Bind($script, $data);
        $php = $this->php_head . $script . $this->php_tail;
        //dompdf 2+ applies page_text()/page_script() only to pages that already
        //exist when the script runs, so it goes at the end of the body: by then
        //every page is laid out and the text repeats on all of them.
        $pos = strripos($template, '</body>');
        if ($pos === false) {
            return $template . $php;
        }
        return substr($template, 0, $pos) . $php . substr($template, $pos);
    }

    /**
     * pdf constructor.
     * @throws Exception
     */
    public function __construct()
    {
        parent::__construct();

        //Puko's error handler turns every warning into a 500, even ones dompdf
        //silences with @ (e.g. libpng "iCCP: known incorrect sRGB profile" from
        //@imagecreatefrompng). Ignore silenced warnings, pass the rest to Puko.
        $previous = null;
        $previous = set_error_handler(function ($errno, $errstr, $errfile, $errline) use (&$previous) {
            if (!(error_reporting() & $errno)) {
                return true;
            }
            if (is_callable($previous)) {
                return call_user_func($previous, $errno, $errstr, $errfile, $errline);
            }
            return false;
        });

        $rootPath = dirname(__DIR__);
        $storagePath = $rootPath . DIRECTORY_SEPARATOR . 'storage';

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        //PHP runs only for the template owner's stored php_script (see SecureTemplate)
        $options->set('isPhpEnabled', self::PhpScriptEnabled());
        $options->set('tempDir', $storagePath . DIRECTORY_SEPARATOR . 'tmp');
        $options->set('fontDir', $storagePath . DIRECTORY_SEPARATOR . 'fonts');
        $options->set('fontCache', $storagePath . DIRECTORY_SEPARATOR . 'tmpfonts');
        $this->dompdf = new Dompdf($options);
    }

    /**
     * @param $id_pdf
     * @return array
     * @throws Exception
     * #Master master-codes.html
     */
    public function update($id_pdf)
    {
        $data['id_pdf'] = $id_pdf;

        return $data;
    }

    /**
     * @param $id_pdf
     * @return array
     *
     * #ClearOutput value false
     * #ClearOutput block false
     * #ClearOutput comment false
     * @throws Exception
     * #Master master-codes.html
     */
    public function html($id_pdf)
    {
        $data['id_pdf'] = $id_pdf;

        return $data;
    }

    /**
     * @param $id_pdf
     * @return array
     *
     * #ClearOutput value false
     * #ClearOutput block false
     * #ClearOutput comment false
     * @throws Exception
     * #Master master-codes.html
     */
    public function style($id_pdf)
    {
        $data['id_pdf'] = $id_pdf;

        return $data;
    }

    /**
     * @param $api_key
     * @param $pdfId
     * @throws Exception
     */
    public function coderender($api_key, $pdfId)
    {
        $pdfRender = pdfContracts::GetPdfRender($api_key, $pdfId);

        $this->outputmode = $pdfRender['output_mode'];
        $this->paper = $pdfRender['paper'];
        $this->orientation = $pdfRender['orientation'];
        $this->html = $pdfRender['html'];
        $this->css = $pdfRender['css'];
        $this->reportname = $pdfRender['report_name'];
        $this->requesttype = $pdfRender['request_type'];
        $this->requestsample = $pdfRender['request_sample'];
        $this->cssexternal = $pdfRender['css_external'];

        $script = $pdfRender['php_script'];
        $php_script = ""; //owner php_script is injected after sanitizing, see SecureTemplate()

        $htmlFactory = $this->head . $this->css . $this->middle . $php_script . $this->cssexternal . $this->html . $this->tail;

        $render = new Pte(false);

        $coreData = json_decode($this->requestsample, true);

        $render->SetValue($coreData);
        $render->SetHtml($htmlFactory, true);
        $template = $render->Output($this);

        if (strpos($this->paper, '[') !== false) {
            $this->paper = json_decode($this->paper);
        }

        $this->dompdf->setPaper($this->paper, $this->orientation);
        $this->dompdf->loadHtml($this->SecureTemplate($template, $script, $coreData));
        $this->dompdf->render();

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/pdf');
        header("Content-Disposition: attachment; filename='{$this->reportname}.pdf'");

        $this->dompdf->stream("{$this->reportname}.pdf", [
            'Attachment' => 0
        ]);

        exit();
    }

    /**
     * #Template master false
     * @param $api_key
     * @param $pdfId
     * @throws Exception
     */
    public function render($api_key, $pdfId)
    {
        $pdfRender = pdfContracts::GetPdfRender($api_key, $pdfId);

        $this->outputmode = $pdfRender['output_mode'];
        $this->paper = $pdfRender['paper'];
        $this->orientation = $pdfRender['orientation'];
        $this->html = $pdfRender['html'];
        $this->css = $pdfRender['css'];
        $this->reportname = $pdfRender['report_name'];
        $this->requesttype = $pdfRender['request_type'];
        $this->requestsample = $pdfRender['request_sample'];
        $this->cssexternal = $pdfRender['css_external'];
        $this->requesturl = $pdfRender['request_url'];

        $script = $pdfRender['php_script'];
        $php_script = ""; //owner php_script is injected after sanitizing, see SecureTemplate()

        $htmlFactory = $this->head . $this->css . $this->middle . $php_script . $this->cssexternal . $this->html . $this->tail;

        $coreData = (array)json_decode($this->requestsample);

        if ($this->requesttype == 'POST') {
            $data['status'] = 'success';
            if (!isset($_POST['jsondata'])) {
                $data['status'] = 'failed';
                $data['reason'] = 'post data [jsondata] is not defined.';
                header('Content-Type: application/json');
                die(json_encode($data));
            }
            $coreData = (array)json_decode($_POST['jsondata'], true);
        }

        if ($this->requesttype == 'URL') {
            $data['status'] = 'success';
            if ($this->requesturl == '') {
                $data['status'] = 'failed';
                $data['reason'] = 'request URL not defined.';
                header('Content-Type: application/json');
                die(json_encode($data));
            }
            $fetch = \plugins\SafeFetch::Get($this->requesturl);
            if (!$fetch) {
                $data['status'] = 'failed';
                $data['reason'] = 'url return zero data.';
                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $coreData = (array)json_decode($fetch, true);
        }

        $response = new Response();
        $response->useMasterLayout = false;

        $render = new Pte(false);
        if ($response->useMasterLayout) {
            $render->SetMaster($response->htmlMaster);
        }
        $render->SetValue($coreData);
        $render->SetHtml($htmlFactory, true);
        $template = $render->Output($this, Pte::VIEW_HTML);

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/pdf');

        if (strpos($this->paper, '[') !== false) {
            $this->paper = json_decode($this->paper);
        }

        $this->dompdf->setPaper($this->paper, $this->orientation);
        $this->dompdf->loadHtml($this->SecureTemplate($template, $script, $coreData));
        $this->dompdf->render();

        //save logs
        $log_pdf = new log_pdf();
        $log_pdf->created = $this->GetServerDateTime();
        $log_pdf->cuid = $pdfRender['user_id'];

        $log_pdf->pdf_id = $pdfId;
        $log_pdf->user_id = $pdfRender['user_id'];
        $log_pdf->sent_at = $this->GetServerDateTime();
        $log_pdf->json_data = json_encode($coreData, true);
        $log_pdf->creator_info = $_POST['creator'] ?? null;
        $log_pdf->processing_time = $render->GetElapsedTime();
        $log_pdf->save();

        if ($this->outputmode == 'Inline') {
            $this->dompdf->stream($this->reportname . '.pdf', array("Attachment" => 0));
        }
        if ($this->outputmode == 'Download') {
            $this->dompdf->stream($this->reportname . '.pdf', array("Attachment" => 1));
        }
        exit();
    }

    /**
     * @param $logID
     * @param $api_key
     * @param $pdfId
     * @throws Exception
     */
    public function timelinerender($logID, $api_key, $pdfId)
    {
        $pdfRender = pdfContracts::GetPdfRender($api_key, $pdfId);
        $logData = log_pdfContracts::GetById($logID);

        $this->outputmode = $pdfRender['output_mode'];
        $this->paper = $pdfRender['paper'];
        $this->orientation = $pdfRender['orientation'];
        $this->html = $pdfRender['html'];
        $this->css = $pdfRender['css'];
        $this->reportname = $pdfRender['report_name'];
        $this->requesttype = $pdfRender['request_type'];
        $this->requestsample = $pdfRender['request_sample'];
        $this->cssexternal = $pdfRender['css_external'];
        $this->requesturl = $pdfRender['request_url'];

        $script = $pdfRender['php_script'];
        $php_script = ""; //owner php_script is injected after sanitizing, see SecureTemplate()

        $htmlFactory = $this->head . $this->css . $this->middle . $php_script . $this->cssexternal . $this->html . $this->tail;

        $coreData = (array)json_decode($logData['json_data'], true);

        $response = new Response();
        $response->useMasterLayout = false;

        $render = new Pte(false);
        if ($response->useMasterLayout) {
            $render->SetMaster($response->htmlMaster);
        }
        $render->SetValue($coreData);
        $render->SetHtml($htmlFactory, true);
        $template = $render->Output($this, Pte::VIEW_HTML);

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/pdf');

        if (strpos($this->paper, '[') !== false) {
            $this->paper = json_decode($this->paper);
        }

        $this->dompdf->setPaper($this->paper, $this->orientation);
        $this->dompdf->loadHtml($this->SecureTemplate($template, $script, $coreData));
        $this->dompdf->render();

        if ($this->outputmode == 'Inline') {
            $this->dompdf->stream($this->reportname . '.pdf', array("Attachment" => 0));
        }
        if ($this->outputmode == 'Download') {
            $this->dompdf->stream($this->reportname . '.pdf', array("Attachment" => 1));
        }
        exit();
    }

    /**
     * @param $id_pdf
     * @return array
     * @throws Exception
     * #Master master-codes.html
     */
    public function timeline($id_pdf)
    {
        $data['id_pdf'] = $id_pdf;

        return $data;
    }

}
