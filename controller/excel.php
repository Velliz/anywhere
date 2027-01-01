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

use model\primary\excelContracts;
use model\primary\log_excelContracts;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use plugins\controller\AnywhereView;
use plugins\model\primary\log_excel;

/**
 * Class excel
 * @package controller
 *
 * #ClearOutput false
 * #Master master.html
 * #Value PageTitle Excel Template
 */
class excel extends AnywhereView
{

    /**
     * @var string
     */
    var $excelname = "";

    /**
     * @var array
     */
    var $columnspecs = array();

    /**
     * @var array
     */
    var $dataspecs = array();

    /**
     * @var string
     */
    var $requesttype = "POST";

    /**
     * @param $id_excel
     * @return array
     * #Master master-codes.html
     */
    public function update($id_excel)
    {
        $data['id_excel'] = $id_excel;

        return $data;
    }

    /**
     * @param $api_key
     * @param $excelId
     * @throws Exception
     * #Template html false
     */
    public function render($api_key, $excelId)
    {
        $mode = 1;

        $excelRender = excelContracts::GetExcelRender($api_key, $excelId);

        $this->excelname = $excelRender['excel_name'];
        $this->columnspecs = json_decode($excelRender['column_specs'], true);
        $this->dataspecs = json_decode($excelRender['data_specs'], true);
        $this->requesttype = $excelRender['request_type'];

        $excel = new Spreadsheet();
        $shit = $excel->getActiveSheet();

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $styleArray = array(
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        );

        $header = [];
        $footer = [];

        $idx = 1;

        $log_data = $this->dataspecs;
        if ($this->requesttype === 'POST') {
            $data['status'] = 'success';
            if (!isset($_POST['jsondata'])) {
                $data['status'] = 'failed';
                $data['reason'] = 'post data [jsondata] is not defined.';
                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $decoded_data = (array)json_decode($_POST['jsondata'], true);
            $log_data = $decoded_data;
            if (isset($decoded_data['tables'])) {
                if (isset($decoded_data['header'])) {
                    $mode = 2;
                    $header = $decoded_data['header'];
                }
                if (isset($decoded_data['footer'])) {
                    $mode = 2;
                    $footer = $decoded_data['footer'];
                }

                $this->dataspecs = $decoded_data['tables'];
            } else {
                $this->dataspecs = $decoded_data;
            }
        }

        if ($this->requesttype === 'URL') {
            throw new Exception('not supported for a moment');
        }

        if ($mode === 1) {
            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}1", $val['display']);
                $shit->getStyle("{$val['column']}1")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}1")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + 2), $item);
                            $shit->getStyle($val['column'] . ($pointer + 2))->applyFromArray($styleArray);
                        }
                    }
                }
            }
        }
        if ($mode === 2) {
            $shit->setCellValue("A{$idx}", $this->excelname);
            $shit->getStyle("A{$idx}:B{$idx}")->getFont()->setBold(true);

            $idx++;

            foreach ($header as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }

            $idx++;

            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}{$idx}", $val['display']);
                $shit->getStyle("{$val['column']}{$idx}")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}{$idx}")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + $idx + 1), $item);
                            $shit->getStyle($val['column'] . ($pointer + $idx + 1))->applyFromArray($styleArray);
                        }
                    }
                }
            }

            $idx = $idx + $this->FooterOffset();

            foreach ($footer as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }
        }

        //save logs
        $log_excel = new log_excel();
        $log_excel->created = $this->GetServerDateTime();
        $log_excel->cuid = $excelRender['user_id'];

        $log_excel->excel_id = $excelId;
        $log_excel->user_id = $excelRender['user_id'];
        $log_excel->sent_at = $this->GetServerDateTime();
        //with header and footer, so the history shows the same document
        $log_excel->json_data = json_encode($log_data, true);
        $log_excel->processing_time = 0.0;
        $log_excel->save();

        $invalidCharacters = $shit->getInvalidCharacters();
        $title = str_replace($invalidCharacters, '.', $this->excelname);
        $shit->setTitle($title);

        $writer = IOFactory::createWriter($excel, "Xlsx");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header(sprintf('Content-Disposition: attachment; filename="%s.xlsx"', $title));
        $writer->save("php://output");

        exit();
    }

    /**
     * @param $api_key
     * @param $excelId
     * @throws Exception
     * #Template html false
     */
    public function coderender($api_key, $excelId)
    {
        $mode = 1;

        $excelRender = excelContracts::GetExcelRender($api_key, $excelId);

        $this->excelname = $excelRender['excel_name'];
        $this->columnspecs = json_decode($excelRender['column_specs'], true);
        $this->dataspecs = json_decode($excelRender['data_specs'], true);
        $this->requesttype = $excelRender['request_type'];

        $excel = new Spreadsheet();
        $shit = $excel->getActiveSheet();

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $styleArray = array(
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        );

        $header = [];
        $footer = [];

        $idx = 1;

        if (isset($this->dataspecs['tables'])) {
            if (isset($this->dataspecs['header'])) {
                $mode = 2;
                $header = $this->dataspecs['header'];
            }
            if (isset($this->dataspecs['footer'])) {
                $mode = 2;
                $footer = $this->dataspecs['footer'];
            }

            $this->dataspecs = $this->dataspecs['tables'];
        }

        if ($mode === 1) {
            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}1", $val['display']);
                $shit->getStyle("{$val['column']}1")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}1")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + 2), $item);
                            $shit->getStyle($val['column'] . ($pointer + 2))->applyFromArray($styleArray);
                        }
                    }
                }
            }
        }
        if ($mode === 2) {
            $shit->setCellValue("A{$idx}", $this->excelname);
            $shit->getStyle("A{$idx}:B{$idx}")->getFont()->setBold(true);

            $idx++;

            foreach ($header as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }

            $idx++;

            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}{$idx}", $val['display']);
                $shit->getStyle("{$val['column']}{$idx}")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}{$idx}")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + $idx + 1), $item);
                            $shit->getStyle($val['column'] . ($pointer + $idx + 1))->applyFromArray($styleArray);
                        }
                    }
                }
            }

            $idx = $idx + $this->FooterOffset();

            foreach ($footer as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }
        }

        $invalidCharacters = $shit->getInvalidCharacters();
        $title = str_replace($invalidCharacters, '.', $this->excelname);
        $shit->setTitle($title);

        $writer = IOFactory::createWriter($excel, "Xlsx");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header(sprintf('Content-Disposition: attachment; filename="%s.xlsx"', $title));
        $writer->save("php://output");

        exit();
    }

    /**
     * @param $logID
     * @param $api_key
     * @param $excelId
     * @return void
     * @throws Exception
     */
    public function timelinerender($logID, $api_key, $excelId)
    {
        $mode = 1;

        $excelRender = excelContracts::GetExcelRender($api_key, $excelId);
        $logData = log_excelContracts::GetById($logID);

        $this->excelname = $excelRender['excel_name'];
        $this->columnspecs = json_decode($excelRender['column_specs'], true);
        $this->dataspecs = json_decode($excelRender['data_specs'], true);
        $this->requesttype = $excelRender['request_type'];

        $excel = new Spreadsheet();
        $shit = $excel->getActiveSheet();

        header("Cache-Control: no-cache");
        header("Pragma: no-cache");
        header("Author: Anywhere 0.1");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $styleArray = array(
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        );

        $header = [];
        $footer = [];

        $idx = 1;

        if ($this->requesttype === 'POST') {
            $decoded_data = (array)json_decode($logData['json_data'], true);
            if (isset($decoded_data['tables'])) {
                if (isset($decoded_data['header'])) {
                    $mode = 2;
                    $header = $decoded_data['header'];
                }
                if (isset($decoded_data['footer'])) {
                    $mode = 2;
                    $footer = $decoded_data['footer'];
                }

                $this->dataspecs = $decoded_data['tables'];
            } else {
                $this->dataspecs = $decoded_data;
            }
        }

        if ($this->requesttype === 'URL') {
            throw new Exception('not supported for a moment');
        }

        if ($mode === 1) {
            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}1", $val['display']);
                $shit->getStyle("{$val['column']}1")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}1")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + 2), $item);
                            $shit->getStyle($val['column'] . ($pointer + 2))->applyFromArray($styleArray);
                        }
                    }
                }
            }
        }
        if ($mode === 2) {
            $shit->setCellValue("A{$idx}", $this->excelname);
            $shit->getStyle("A{$idx}:B{$idx}")->getFont()->setBold(true);

            $idx++;

            foreach ($header as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }

            $idx++;

            foreach ($this->columnspecs as $key => $val) {
                $shit->getColumnDimension($val['column'])->setWidth((int)$val['width']);
                $shit->setCellValue("{$val['column']}{$idx}", $val['display']);
                $shit->getStyle("{$val['column']}{$idx}")->getFont()->setBold(true);
                $shit->getStyle("{$val['column']}{$idx}")->applyFromArray($styleArray);
                foreach ($this->dataspecs as $x => $y) {
                    if ($y['key'] === $val['key']) {
                        foreach ($y['value'] as $pointer => $item) {
                            $shit->setCellValue($val['column'] . ($pointer + $idx + 1), $item);
                            $shit->getStyle($val['column'] . ($pointer + $idx + 1))->applyFromArray($styleArray);
                        }
                    }
                }
            }

            $idx = $idx + $this->FooterOffset();

            foreach ($footer as $key => $val) {
                $shit->setCellValue("A{$idx}", $val['key']);
                $shit->setCellValue("B{$idx}", $val['value']);
                $idx++;
            }
        }

        $invalidCharacters = $shit->getInvalidCharacters();
        $title = str_replace($invalidCharacters, '.', $this->excelname);
        $shit->setTitle($title);

        $writer = IOFactory::createWriter($excel, "Xlsx");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header(sprintf('Content-Disposition: attachment; filename="%s.xlsx"', $title));
        $writer->save("php://output");

        exit();
    }

    /**
     * @param $id_excel
     * @return array
     * @throws Exception
     * #Master master-codes.html
     */
    public function timeline($id_excel = '')
    {
        $data['id_excel'] = $id_excel;

        return $data;
    }

    /**
     * Rows between the column titles and the footer: below the longest column,
     * and never closer than the number of columns (where it has always been).
     * @return int
     */
    private function FooterOffset()
    {
        $rows = 0;
        foreach ($this->dataspecs as $item) {
            $rows = max($rows, sizeof($item['value']));
        }
        return max(sizeof($this->columnspecs), $rows + 1);
    }

}
