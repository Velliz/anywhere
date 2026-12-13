<?php

namespace plugins;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Class DomPdf Writer
 * @package plugins
 */
class DomPdfWriter extends \PhpOffice\PhpSpreadsheet\Writer\Pdf\Dompdf
{
    /**
     * @return Dompdf
     */
    protected function createExternalWriterInstance()
    {
        $options = new Options();

        //renders uploaded spreadsheets (api/convert): images are embedded as data URIs,
        //so nothing needs to be fetched remotely or from the local filesystem
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);

        $instance = new Dompdf($options);

        $instance->setPaper('A4', 'landscape');

        return $instance;
    }

    /**
     * @param $filename
     * @param int $flags
     * @return void
     */
    public function save($filename, int $flags = 0): void
    {
        $fileHandle = parent::prepareForSave($filename);

        $pdf = $this->createExternalWriterInstance();

        $pdf->loadHtml($this->generateHTMLAll());
        $pdf->render();

        fwrite($fileHandle, $pdf->output());

        parent::restoreStateAfterSave();
    }
}
