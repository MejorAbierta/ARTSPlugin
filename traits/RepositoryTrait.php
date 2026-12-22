<?php

namespace APP\plugins\generic\arts\traits;

use APP\facades\Repo;
use PKP\db\DAORegistry;
use APP\core\Application;

trait RepositoryTrait
{
    public function author($args, $request, $fromyaml = null)
    {
        $collector = Repo::author()->getCollector();
        return $this->processRepoRequest($collector, $args, $fromyaml);
    }

    public function category($args, $request, $fromyaml = null)
    {
        $collector = Repo::category()->getCollector();
        return $this->processRepoRequest($collector, $args, $fromyaml);
    }

    public function decision($args, $request, $fromyaml = null)
    {
        $collector = Repo::decision()->getCollector();
        return $this->processRepoRequest($collector, $args, $fromyaml);
    }

    public function institution($args, $request, $fromyaml = null)
    {

        $contextId = $this->getJournalId();
        $data = Repo::institution()
            ->getCollector()
            ->filterByContextIds([$contextId]);

        if (is_string($args)) {
            $this->initFilter($args, $data);
        }

        $data = $data->getMany();


        if ($fromyaml == null) {
            header('content-type: text/json');
            echo json_encode($data);
        } else {
            return $data;
        }
    }

    function reviews($args, $request, $fromyaml = null)
    {


        $contextId = $this->getJournalId();
        $data = Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId]);

        if (is_string($args) || is_array($args)) {
            $this->initFilter($args, $data);
        } else if (isset($args[0])) {
            $data->filterByIssueIds([$args[0]]);
        }

        $reviewYearFilters = [];
        $submissionFilters = [];
        foreach ($this->customfilters as $customFilter) {
            if (strtolower($customFilter[0]) === 'year') {
                $reviewYearFilters[] = $customFilter;
            } else {
                $submissionFilters[] = $customFilter;
            }
        }

        $data = $data->getMany();

        if (count($submissionFilters) > 0) {
            foreach ($submissionFilters as $customFilter) {
                $data = $this->filterBy($data, $customFilter[0], $customFilter[1]);
            }
        }
        $this->customfilters = [];

        $ids = [];
        foreach ($data as $obj) {
            if (is_object($obj) && method_exists($obj, 'getId')) {
                $ids[] = $obj->getId();
                continue;
            }

            $submission = (array) $obj;
            $submissionId = $submission['_data']['id'] ?? $submission['id'] ?? null;
            if ($submissionId !== null) {
                $ids[] = $submissionId;
            }
        }

        $data = Repo::reviewAssignment()
            ->getCollector()
            ->filterByContextIds([$contextId])
            ->filterBySubmissionIds($ids)
            ->getMany();

        foreach ($reviewYearFilters as $yearFilter) {
            $years = array_map('trim', explode(',', (string) $yearFilter[1]));
            $filteredReviews = [];

            foreach ($data as $review) {
                $lastModified = $review->getLastModified();
                if ($lastModified !== null && in_array(substr((string) $lastModified, 0, 4), $years, true)) {
                    $filteredReviews[] = $review;
                }
            }

            $data = $filteredReviews;
        }

        if ($fromyaml == null) {
            header('content-type: text/json');
            echo json_encode($data);
        } else {
            return $data;
        }
    }

    function eventlogs($args, $request, $fromyaml = null)
    {
        if (!isset($args[0])) {
            error_log("submission id expected");
            return;
        }


        $contextId = $this->getJournalId();
        $data = Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId]);

        if (is_string($args)) {
            $this->initFilter($args, $data);
        } else if (isset($args[0])) {
            $ids = [$args[0]];
        }

        $eventLogYearFilters = [];
        $submissionFilters = [];
        foreach ($this->customfilters as $customFilter) {
            if (strtolower($customFilter[0]) === 'year') {
                $eventLogYearFilters[] = $customFilter;
            } else {
                $submissionFilters[] = $customFilter;
            }
        }

        $data = $data->getMany();

        if (count($submissionFilters) > 0) {
            foreach ($submissionFilters as $customFilter) {
                $data = $this->filterBy($data, $customFilter[0], $customFilter[1]);
            }
        }
        $this->customfilters = [];

        $ids = [];
        foreach ($data as $obj) {
            if (is_object($obj) && method_exists($obj, 'getId')) {
                $ids[] = $obj->getId();
                continue;
            }

            $submission = (array) $obj;
            $submissionId = $submission['_data']['id'] ?? $submission['id'] ?? null;
            if ($submissionId !== null) {
                $ids[] = $submissionId;
            }
        }

        $data = Repo::eventLog()
            ->getCollector()
            ->filterByAssoc(Application::ASSOC_TYPE_SUBMISSION, $ids)
            ->getMany();

        foreach ($eventLogYearFilters as $yearFilter) {
            $years = array_map('trim', explode(',', (string) $yearFilter[1]));
            $filteredEventLogs = [];

            foreach ($data as $eventLog) {
                if (is_object($eventLog) && method_exists($eventLog, 'getData')) {
                    $dateLogged = $eventLog->getData('dateLogged');
                } else {
                    $eventLogArray = (array) $eventLog;
                    $dateLogged = $eventLogArray['_data']['dateLogged']
                        ?? $eventLogArray['dateLogged']
                        ?? null;
                }

                if ($dateLogged !== null && in_array(substr((string) $dateLogged, 0, 4), $years, true)) {
                    $filteredEventLogs[] = $eventLog;
                }
            }

            $data = $filteredEventLogs;
        }

        if ($fromyaml == null) {
            header('content-type: text/json');
            echo json_encode($data);
        } else {
            return $data;
        }
    }
}
