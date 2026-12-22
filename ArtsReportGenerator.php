<?php

namespace APP\plugins\generic\arts;

use Symfony\Component\Yaml\Yaml;
use APP\plugins\generic\arts\ArtsReportTemplate;

require_once __DIR__ . '/Utils.php';

class ArtsReportGenerator
{
    private $plugin;
    private $handler;

    public function __construct($plugin, $handler)
    {
        $this->plugin = $plugin;
        $this->handler = $handler;
    }

    public function generate($args, $request, $fromyaml = "yes")
    {
        if (sizeof($args) <= 0) {
            return;
        }

        $filePath = dirname(__FILE__, 1) . '/configs/' . $args[0] . '.yaml';

        try {
            $yaml = Yaml::parseFile($filePath);
        } catch (\Throwable $th) {
            return "Invalid yaml </br> $th";
        }

        $values = [];
        if ($yaml['report']['config']['input'] != null) {
            $filePath = dirname(__FILE__, 1) .'/'. $yaml['report']['config']['input'];
            $values = json_decode(file_get_contents($filePath), true);
        }else{

        foreach ($yaml['report']['data'] as $data) {
            if(!array_key_exists('output', $data)){
                $fields = [];
            }else if ($data['output']['fields'] == null) {
                $fields = [];
            } else {
                $fields = explode(",", $data['output']['fields']);
                if (count($fields) == 0) {
                    $fields = [$data['output']['fields']];
                }
            }

            $this->handler->customfilters = [];
            try {
                $output = call_user_func([$this->handler, $data['operation']], $data['params'], $request, $fromyaml);
            } catch (\Throwable $th) {
                return $data['operation'] . "->" . $th->getMessage();
            }

            if (count($this->handler->customfilters) > 0) {
                foreach ($this->handler->customfilters as $key => $value) {
                    $output = $this->handler->filterBy($output, $value[0], $value[1]);
                }
            }
            if (count($fields) > 0) {
                $filtered = $this->filterFields($output, $fields);
            } else {
                $filtered = $this->cleanArray($output);
            }

            if (isset($data['output']['operation'])) {
                if ($data['output']['operation'] == 'count' && is_array($filtered)) {
                    $operationKey = $data['output']['operation'];
                    array_unshift($filtered, [$operationKey => count($filtered)]);
                }
            }
            if ($filtered != "No data") {
                $res = null;
                if (!is_array($filtered)) {
                    $filtered = (array) $filtered;
                }

                if (is_array($filtered) && array_key_exists(0, $filtered)) {
                    $res = array_values($filtered);
                } else {
                    $res = $filtered;
                }
                if(count($res)==1){
                    $res = $res[array_key_first($res)];
                }
                switch ($yaml['report']['config']['format']) {
                    case 'csv':
                        $values[$data['id']] = json_to_csv_string(json_encode($res));
                        break;
                    default:
                        $values[$data['id']] = $res;
                        break;
                }
            }
        }
        }
        $simpleName = str_replace(" ", "_", $yaml['report']['config']['name']);
        switch ($yaml['report']['config']['format']) {
            case 'json':
                header('content-type: text/json');
                return json_encode($values);
                break;
            case 'csv':
                download_csvs($values, $simpleName);
                break;
            case 'html':
                $form = new ArtsReportTemplate($this->plugin, $yaml['report']['config']['template']);
                $form->initData();
                if ($request->isPost($request)) {
                } else {
                    $form->display($request, $yaml['report']['config']['template'], $values);
                }
                break;
            case 'xml':
                $dom = new \DOMDocument();
                $root = $dom->createElement($simpleName);
                $dom->appendChild($root);
                arrayToXml($values, $root, $dom);
                $dom->formatOutput = true;
                header('Content-Type: application/xml; charset=UTF-8');
                return $dom->saveXML();

                break;

            default:

                break;
        }
    }

    function filterFields($data, $fields)
    {
        if ($data == null) {
            return "No data";
        }

        if (is_string($data)) {
            return $data;
        }
        $result = [];

        foreach ($data as $key => $item) {
            $item = (array) $item;
            $row = [];

            if ($fields[0] == "") {
                if (isset($item['_data'])) {
                    $result[] = $item['_data'];
                } else {
                    $result[] = $item;
                }
            } else {
                foreach ($fields as $field) {
                    if (isset($item['_data'][$field])) {
                        $row[$field] = $item['_data'][$field];
                    } else if (isset($item[$field])) {
                        $row[$field] = $item[$field];
                    }
                }
                if (count($row) > 0) {
                    $result[] = $row;
                }
            }
        }
        return $result;
    }

    function cleanArray($data)
    {
        if ($data == null) {
            return "No data";
        }

        if (is_string($data)) {
            return $data;
        }
        $result = [];

        foreach ($data as $key => $item) {
            $item = (array) $item;

            if (isset($item['_data'])) {
                $result[] = $item['_data'];
            } else if (count($item) == 0) {
                //
            } else {
                return $data;
            }
        }
        return $result;
    }
}