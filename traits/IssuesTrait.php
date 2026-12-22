<?php

namespace APP\plugins\generic\arts\traits;

use APP\core\Application;
use APP\facades\Repo;
use PKP\submission\PKPSubmission;

trait IssuesTrait
{
    function issues($args, $request, $fromyaml = null)
    {

        $contextId = $this->getJournalId();
        $data = Repo::issue()
            ->getCollector()
            ->filterByContextIds([$contextId]);

        //is string when recived from yaml
        if (is_string($args) || (is_array($args) && isset($args[0]) && (str_contains((string) $args[0], '=') || (count($args) === 2 && !is_numeric($args[0]))))) {

            $this->initFilter($args, $data);
        } else if (isset($args[0])) {
            $data->filterByIssueIds([$args[0]]);
        }
        $data = $data->getMany();

        if (count($this->customfilters) > 0) {
            foreach ($this->customfilters as $customFilter) {
                $data = $this->filterBy($data, $customFilter[0], $customFilter[1]);
            }
            $this->customfilters = [];
        }

        foreach ($data as $key => $item) {
            //echo json_encode($item->_data["id"]);
            $item->_data["submissions"] = Repo::submission()
                ->getCollector()
                ->filterByContextIds([$contextId])
                ->filterByIssueIds([$item->_data["id"]])
                ->filterByStatus([PKPSubmission::STATUS_PUBLISHED])
                ->orderBy('seq', 'ASC')
                ->getMany();
        }

        if ($fromyaml == null) {
            header('content-type: text/json');
            return json_encode($data);
        } else {
            return $data;
        }
    }

}

